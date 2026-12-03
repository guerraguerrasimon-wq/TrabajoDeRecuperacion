<?php

declare(strict_types=1);

/**
 * Pruebas de integración del Plan de Mejoramiento ADSO.
 *
 * Requiere el servidor PHP en ejecución y MySQL importado:
 *   php -S 0.0.0.0:8000 -t public public/index.php
 *
 * Ejecutar:
 *   php tests/run_all.php
 */

$baseUrl = rtrim((string) (getenv('BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
$config = require dirname(__DIR__) . '/config/config.php';
$apiKey = (string) ($config['api']['key'] ?? 'plan-mejora-adso-api-key-2026');

$pdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db']['host'],
        $config['db']['port'],
        $config['db']['database']
    ),
    (string) $config['db']['username'],
    (string) $config['db']['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

const TEST_DOC = '9901234567';
const TEST_DOC_ALT = '9907654321';
const TEST_DOC_INJECTION = '9905554444';
const TEST_DOC_INTEGRATION = '9908887777';

$pdo->exec(
    "DELETE FROM aprendices WHERE documento IN ('" .
    implode("','", [TEST_DOC, TEST_DOC_ALT, TEST_DOC_INJECTION, TEST_DOC_INTEGRATION]) .
    "')"
);

$results = [];
$currentActivity = '';

final class TestResponse
{
    /**
     * @param array<string, array<int, string>> $headers
     */
    public function __construct(
        public int $status,
        public array $headers,
        public string $body,
        public string $url = ''
    ) {
    }

    public function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? [];
        return $values === [] ? null : (string) end($values);
    }

    /**
     * @return array<int, string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        $decoded = json_decode($this->body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('La respuesta no contiene un JSON válido: ' . substr($this->body, 0, 300));
        }

        return $decoded;
    }

    public function locationPath(): ?string
    {
        $location = $this->header('location');
        if ($location === null || $location === '') {
            return null;
        }

        $path = parse_url($location, PHP_URL_PATH);
        $query = parse_url($location, PHP_URL_QUERY);
        return is_string($path) ? $path . ($query ? '?' . $query : '') : null;
    }
}

final class TestHttp
{
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'pm_http_') ?: sys_get_temp_dir() . '/pm_http.cookies';
        file_put_contents($this->jar, '');
    }

    /**
     * @param array<string, mixed>|string|null $body
     * @param array<int, string> $headers
     */
    public function request(
        string $method,
        string $path,
        array|string|null $body = null,
        array $headers = [],
        bool $follow = false
    ): TestResponse {
        $url = str_starts_with($path, 'http') ? $path : $this->base . $path;
        $lines = [];
        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException('No fue posible inicializar cURL.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$lines): int {
                $trimmed = rtrim($line, "\r\n");
                if ($trimmed !== '') {
                    $lines[] = $trimmed;
                }
                return strlen($line);
            },
        ];

        curl_setopt_array($ch, $options);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                curl_setopt(
                    $ch,
                    CURLOPT_POSTFIELDS,
                    is_array($body) ? http_build_query($body) : $body
                );
            }
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
            }
        }

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Error de conexión con ' . $url . ': ' . $error);
        }

        $parsedHeaders = [];
        foreach ($lines as $line) {
            if (str_starts_with($line, 'HTTP/') || !str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $parsedHeaders[strtolower(trim($name))][] = trim($value);
        }

        $response = new TestResponse($status, $parsedHeaders, (string) $raw, $url);

        if ($follow && in_array($status, [301, 302, 303, 307, 308], true)) {
            $location = $response->locationPath();
            if ($location !== null) {
                return $this->request('GET', $location, null, [], false);
            }
        }

        return $response;
    }

    public function cookieJar(): string
    {
        return $this->jar;
    }
}

function fail(string $message): never
{
    throw new RuntimeException($message);
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        fail(($message !== '' ? $message . ' ' : '') . 'Se esperaba ' . var_export($expected, true) . ', se obtuvo ' . var_export($actual, true) . '.');
    }
}

function assertTrue(bool $condition, string $message = ''): void
{
    if (!$condition) {
        fail($message !== '' ? $message : 'La condición esperada no se cumplió.');
    }
}

function assertContains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        fail(($message !== '' ? $message . ' ' : '') . 'No se encontró "' . $needle . '" en la respuesta.');
    }
}

function assertNotContains(string $needle, string $haystack, string $message = ''): void
{
    if (str_contains($haystack, $needle)) {
        fail(($message !== '' ? $message . ' ' : '') . 'No se esperaba encontrar "' . $needle . '" en la respuesta.');
    }
}

function assertJson(bool $condition, string $message = ''): void
{
    assertTrue($condition, $message);
}

function csrfToken(string $html): string
{
    if (!preg_match('/name="_token" value="([^"]+)"/', $html, $matches)) {
        fail('No se encontró el token CSRF en el HTML.');
    }

    return $matches[1];
}

function login(TestHttp $http, string $email = 'admin@sena.edu.co', string $password = 'Admin123*'): TestResponse
{
    $loginPage = $http->request('GET', '/login');
    assertSame(200, $loginPage->status, 'La página de login no respondió 200.');
    $token = csrfToken($loginPage->body);
    $response = $http->request('POST', '/login', [
        '_token' => $token,
        'email' => $email,
        'password' => $password,
    ]);

    assertSame(302, $response->status, 'El login válido no redirigió.');
    return $response;
}

function dbCount(PDO $pdo, string $documento): int
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM aprendices WHERE documento = :documento');
    $statement->execute([':documento' => $documento]);
    return (int) $statement->fetchColumn();
}

function dbRow(PDO $pdo, string $documento): ?array
{
    $statement = $pdo->prepare('SELECT * FROM aprendices WHERE documento = :documento LIMIT 1');
    $statement->execute([':documento' => $documento]);
    $row = $statement->fetch();
    return $row ?: null;
}

function test(string $activity, string $id, string $description, callable $callback): void
{
    global $results, $currentActivity;
    $currentActivity = $activity;

    try {
        $callback();
        $results[] = [
            'activity' => $activity,
            'id' => $id,
            'description' => $description,
            'status' => 'PASS',
        ];
        echo "PASS  {$activity}  {$id}  {$description}\n";
    } catch (Throwable $exception) {
        $results[] = [
            'activity' => $activity,
            'id' => $id,
            'description' => $description,
            'status' => 'FAIL',
            'error' => $exception->getMessage(),
        ];
        echo "FAIL  {$activity}  {$id}  {$description}\n      -> {$exception->getMessage()}\n";
    }
}

function webCreate(TestHttp $http, string $documento, string $nombre, string $correo, string $programa, string $estado): int
{
    $form = $http->request('GET', '/aprendices/create');
    assertSame(200, $form->status, 'No se pudo abrir el formulario de creación.');
    $token = csrfToken($form->body);
    $response = $http->request('POST', '/aprendices', [
        '_token' => $token,
        'documento' => $documento,
        'nombre' => $nombre,
        'correo' => $correo,
        'programa' => $programa,
        'estado' => $estado,
    ]);

    assertSame(302, $response->status, 'La creación web no redirigió.');
    $location = $response->locationPath() ?? '';
    if (!preg_match('#^/aprendices/([0-9]+)$#', $location, $matches)) {
        fail('La creación web no redirigió al detalle del registro: ' . $location);
    }

    return (int) $matches[1];
}

function apiRequest(TestHttp $http, string $method, string $path, ?array $payload = null, bool $withKey = true): TestResponse
{
    global $apiKey;
    $headers = ['Accept: application/json'];

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    if ($withKey) {
        $headers[] = 'X-API-Key: ' . $apiKey;
    }

    $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $http->request($method, $path, $body, $headers);
}

$startedAt = date('Y-m-d H:i:s');

// =====================================================================
// ACTIVIDAD 1 · AUTENTICACIÓN
// =====================================================================
test('01_autenticacion', 'AUTH-01', 'La página de login carga con formulario y token CSRF', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/login');
    assertSame(200, $response->status);
    assertContains('Iniciar sesión', $response->body);
    assertContains('name="email"', $response->body);
    assertContains('name="password"', $response->body);
    assertContains('name="_token"', $response->body);
    assertTrue(str_contains((string) $response->header('content-type'), 'text/html'), 'El login debe ser HTML.');
});

test('01_autenticacion', 'AUTH-02', 'Una ruta protegida redirige al login sin sesión', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/aprendices');
    assertSame(302, $response->status);
    assertSame('/login', $response->locationPath());

    $login = $http->request('GET', '/login');
    assertContains('Debes iniciar sesión para acceder a esta sección.', $login->body);
});

test('01_autenticacion', 'AUTH-03', 'El formulario vacío se valida en el servidor', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $page = $http->request('GET', '/login');
    $token = csrfToken($page->body);
    $post = $http->request('POST', '/login', ['_token' => $token, 'email' => '', 'password' => '']);
    assertSame(302, $post->status);

    $result = $http->request('GET', $post->locationPath() ?? '/login');
    assertContains('El correo electrónico es obligatorio.', $result->body);
    assertContains('La contraseña es obligatoria.', $result->body);
});

test('01_autenticacion', 'AUTH-04', 'El servidor rechaza un correo con formato inválido', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $page = $http->request('GET', '/login');
    $token = csrfToken($page->body);
    $post = $http->request('POST', '/login', [
        '_token' => $token,
        'email' => 'correo-invalido',
        'password' => 'Admin123*',
    ]);
    $result = $http->request('GET', $post->locationPath() ?? '/login');
    assertContains('Ingresa un correo electrónico válido.', $result->body);
});

test('01_autenticacion', 'AUTH-05', 'Las credenciales incorrectas no crean sesión', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $page = $http->request('GET', '/login');
    $token = csrfToken($page->body);
    $post = $http->request('POST', '/login', [
        '_token' => $token,
        'email' => 'admin@sena.edu.co',
        'password' => 'PasswordIncorrecto*',
    ]);
    assertSame(302, $post->status);

    $result = $http->request('GET', $post->locationPath() ?? '/login');
    assertContains('Correo o contraseña incorrectos', $result->body);

    $protected = $http->request('GET', '/dashboard');
    assertSame(302, $protected->status);
    assertSame('/login', $protected->locationPath());
});

test('01_autenticacion', 'AUTH-06', 'La autenticación resiste un intento de inyección SQL', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $page = $http->request('GET', '/login');
    $token = csrfToken($page->body);
    $post = $http->request('POST', '/login', [
        '_token' => $token,
        'email' => 'admin@sena.edu.co',
        'password' => "' OR '1'='1' -- ",
    ]);
    assertSame(302, $post->status);
    $result = $http->request('GET', $post->locationPath() ?? '/login');
    assertNotContains('Administrador SENA', $result->body);
    assertContains('Correo o contraseña incorrectos', $result->body);
});

test('01_autenticacion', 'AUTH-07', 'Una petición POST sin token CSRF responde 419', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('POST', '/login', [
        'email' => 'admin@sena.edu.co',
        'password' => 'Admin123*',
    ]);
    assertSame(419, $response->status);
});

test('01_autenticacion', 'AUTH-08', 'Las credenciales válidas crean sesión y muestran el dashboard', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $login = login($http);
    $response = $http->request('GET', '/dashboard');
    assertSame(200, $response->status);
    assertContains('Dashboard', $response->body);
    assertContains('Administrador SENA', $response->body);
    assertContains('Total aprendices', $response->body);
    assertContains('Sesión iniciada correctamente', $response->body);
});

test('01_autenticacion', 'AUTH-09', 'La sesión se mantiene entre peticiones y la cookie es segura', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $page = $http->request('GET', '/aprendices');
    assertSame(200, $page->status);
    assertContains('Gestión de aprendices', $page->body);

    $loginPage = (new TestHttp($baseUrl))->request('GET', '/login');
    $cookie = implode("\n", $loginPage->headerValues('set-cookie'));
    assertContains('HttpOnly', $cookie);
    assertContains('SameSite=Lax', $cookie);
});

test('01_autenticacion', 'AUTH-10', 'El cierre de sesión destruye el acceso y muestra confirmación', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $dashboard = $http->request('GET', '/dashboard');
    $token = csrfToken($dashboard->body);

    $logout = $http->request('POST', '/logout', ['_token' => $token]);
    assertSame(302, $logout->status);
    assertSame('/login', $logout->locationPath());

    $after = $http->request('GET', '/login');
    assertContains('Sesión cerrada correctamente', $after->body);

    $protected = $http->request('GET', '/dashboard');
    assertSame(302, $protected->status);
    assertSame('/login', $protected->locationPath());
});

test('01_autenticacion', 'AUTH-11', 'Las contraseñas están almacenadas con hash, no en texto plano', function () use ($pdo): void {
    $rows = $pdo->query('SELECT correo, password_hash FROM usuarios ORDER BY id')->fetchAll();
    assertTrue(count($rows) >= 2, 'Deben existir al menos los dos usuarios de prueba.');
    foreach ($rows as $row) {
        assertTrue(str_starts_with((string) $row['password_hash'], '$2y$'), 'El hash de ' . $row['correo'] . ' no es bcrypt.');
        assertTrue(!in_array($row['password_hash'], ['Admin123*', 'Instructor123*'], true), 'Se encontró una contraseña en texto plano.');
    }
});

// =====================================================================
// ACTIVIDAD 2 · CRUD
// =====================================================================
test('02_crud', 'CRUD-01', 'El listado muestra los registros reales de MySQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/aprendices');
    assertSame(200, $response->status);
    assertContains('Listado de aprendices', $response->body);
    assertContains('Laura Méndez', $response->body);
    assertContains('1001234567', $response->body);
    assertContains('Activo', $response->body);

    $dbTotal = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    assertContains('de ' . $dbTotal . ' registro', $response->body);
});

test('02_crud', 'CRUD-02', 'Los filtros por estado y búsqueda funcionan sobre MySQL', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);

    $inactive = $http->request('GET', '/aprendices?estado=Inactivo');
    assertSame(200, $inactive->status);
    assertContains('Diana Ruiz', $inactive->body);
    assertNotContains('Laura Méndez', $inactive->body);
    assertContains('Inactivo', $inactive->body);

    $search = $http->request('GET', '/aprendices?search=Laura');
    assertSame(200, $search->status);
    assertContains('Laura Méndez', $search->body);
    assertNotContains('Carlos Pérez', $search->body);
});

test('02_crud', 'CRUD-03', 'La búsqueda no es vulnerable a inyección SQL', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/aprendices?search=' . urlencode("' OR '1'='1' -- "));
    assertSame(200, $response->status);
    assertContains('No encontramos aprendices con esos filtros', $response->body);
    assertNotContains('Laura Méndez', $response->body);
});

test('02_crud', 'CRUD-04', 'El formulario de creación valida campos obligatorios', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $before = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    $form = $http->request('GET', '/aprendices/create');
    $token = csrfToken($form->body);

    $post = $http->request('POST', '/aprendices', [
        '_token' => $token,
        'documento' => '',
        'nombre' => '',
        'correo' => '',
        'programa' => '',
        'estado' => '',
    ]);
    assertSame(302, $post->status);
    $result = $http->request('GET', $post->locationPath() ?? '/aprendices/create');
    assertContains('El campo documento es obligatorio.', $result->body);
    assertContains('El campo nombre es obligatorio.', $result->body);
    assertContains('El campo correo es obligatorio.', $result->body);
    assertContains('El campo programa es obligatorio.', $result->body);
    assertSame($before, (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn(), 'No debe insertarse un registro inválido.');
});

test('02_crud', 'CRUD-05', 'El formulario rechaza un correo inválido y un documento corto', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $form = $http->request('GET', '/aprendices/create');
    $token = csrfToken($form->body);

    $post = $http->request('POST', '/aprendices', [
        '_token' => $token,
        'documento' => '123',
        'nombre' => 'Prueba Inválida',
        'correo' => 'correo-sin-arroba',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    $result = $http->request('GET', $post->locationPath() ?? '/aprendices/create');
    assertContains('El documento debe contener entre 6 y 15 dígitos numéricos.', $result->body);
    assertContains('El correo electrónico no tiene un formato válido.', $result->body);
});

test('02_crud', 'CRUD-06', 'El formulario rechaza un estado no permitido', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $form = $http->request('GET', '/aprendices/create');
    $token = csrfToken($form->body);

    $post = $http->request('POST', '/aprendices', [
        '_token' => $token,
        'documento' => '9900000001',
        'nombre' => 'Prueba Estado',
        'correo' => 'estado@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Pendiente',
    ]);
    $result = $http->request('GET', $post->locationPath() ?? '/aprendices/create');
    assertContains('El estado debe ser Activo o Inactivo.', $result->body);
});

test('02_crud', 'CRUD-07', 'El formulario crea un aprendiz y lo guarda en MySQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $id = webCreate($http, TEST_DOC, 'Aprendiz de Prueba', 'aprendiz.prueba@correo.com', 'ADSO', 'Activo');
    assertTrue($id > 0, 'El ID devuelto no es válido.');

    $row = dbRow($pdo, TEST_DOC);
    assertTrue($row !== null, 'El registro no se guardó en MySQL.');
    assertSame('Aprendiz de Prueba', $row['nombre']);
    assertSame('Activo', $row['estado']);

    $show = $http->request('GET', '/aprendices/' . $id);
    assertSame(200, $show->status);
    assertContains('Aprendiz de Prueba', $show->body);
    assertContains('Aprendiz registrado correctamente', $show->body);
});

test('02_crud', 'CRUD-08', 'No se permiten documentos duplicados', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $before = dbCount($pdo, TEST_DOC);
    $form = $http->request('GET', '/aprendices/create');
    $token = csrfToken($form->body);

    $post = $http->request('POST', '/aprendices', [
        '_token' => $token,
        'documento' => TEST_DOC,
        'nombre' => 'Duplicado',
        'correo' => 'duplicado@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(302, $post->status);
    $result = $http->request('GET', $post->locationPath() ?? '/aprendices/create');
    assertContains('Ya existe un aprendiz registrado con este documento.', $result->body);
    assertSame($before, dbCount($pdo, TEST_DOC), 'El duplicado no debe insertarse.');
});

test('02_crud', 'CRUD-09', 'El registro guarda texto con caracteres SQL como dato literal', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $name = "Prueba O'Reilly <script>alert('x')</script>";
    webCreate($http, TEST_DOC_INJECTION, $name, 'inyeccion@correo.com', 'ADSO', 'Activo');
    $row = dbRow($pdo, TEST_DOC_INJECTION);
    assertTrue($row !== null, 'No se guardó el registro con caracteres especiales.');
    assertSame($name, $row['nombre']);
    assertSame('aprendices', $pdo->query("SHOW TABLES LIKE 'aprendices'")->fetchColumn());
});

test('02_crud', 'CRUD-10', 'La vista de detalle escapa el HTML almacenado', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC_INJECTION);
    assertTrue($row !== null);
    $show = $http->request('GET', '/aprendices/' . $row['id']);
    assertSame(200, $show->status);
    assertContains("Prueba O&#039;Reilly", $show->body);
    assertNotContains("<script>alert('x')</script>", $show->body);
});

test('02_crud', 'CRUD-11', 'La edición actualiza el registro en MySQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC);
    assertTrue($row !== null);
    $edit = $http->request('GET', '/aprendices/' . $row['id'] . '/edit');
    assertSame(200, $edit->status);
    $token = csrfToken($edit->body);

    $post = $http->request('POST', '/aprendices/' . $row['id'], [
        '_token' => $token,
        'documento' => TEST_DOC,
        'nombre' => 'Aprendiz Actualizado',
        'correo' => 'actualizado@correo.com',
        'programa' => 'Programación de Software',
        'estado' => 'Inactivo',
    ]);
    assertSame(302, $post->status);
    $updated = dbRow($pdo, TEST_DOC);
    assertSame('Aprendiz Actualizado', $updated['nombre']);
    assertSame('Inactivo', $updated['estado']);
    assertSame('Programación de Software', $updated['programa']);

    $show = $http->request('GET', '/aprendices/' . $row['id']);
    assertContains('Aprendiz Actualizado', $show->body);
    assertContains('Aprendiz actualizado correctamente', $show->body);
});

test('02_crud', 'CRUD-12', 'La edición rechaza un documento perteneciente a otro registro', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC);
    $edit = $http->request('GET', '/aprendices/' . $row['id'] . '/edit');
    $token = csrfToken($edit->body);
    $post = $http->request('POST', '/aprendices/' . $row['id'], [
        '_token' => $token,
        'documento' => '1001234567',
        'nombre' => 'Duplicado Editado',
        'correo' => 'duplicado.editado@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(302, $post->status);
    $result = $http->request('GET', $post->locationPath() ?? '/aprendices/' . $row['id'] . '/edit');
    assertContains('Ya existe un aprendiz registrado con este documento.', $result->body);
    assertSame(TEST_DOC, dbRow($pdo, TEST_DOC)['documento']);
});

test('02_crud', 'CRUD-13', 'La eliminación borra el registro de MySQL y muestra confirmación', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC);
    $show = $http->request('GET', '/aprendices/' . $row['id']);
    $token = csrfToken($show->body);
    $delete = $http->request('POST', '/aprendices/' . $row['id'] . '/delete', ['_token' => $token]);
    assertSame(302, $delete->status);
    assertSame('/aprendices', $delete->locationPath());
    assertSame(0, dbCount($pdo, TEST_DOC), 'El registro no se eliminó.');

    $list = $http->request('GET', '/aprendices');
    assertContains('fue eliminado correctamente', $list->body);
});

test('02_crud', 'CRUD-14', 'El detalle de un ID inexistente responde 404', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/aprendices/999999');
    assertSame(404, $response->status);
    assertContains('no existe o ya fue eliminado', $response->body);
});

test('02_crud', 'CRUD-15', 'Las acciones de escritura web exigen token CSRF', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $before = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    $response = $http->request('POST', '/aprendices', [
        'documento' => '9901112223',
        'nombre' => 'Sin token',
        'correo' => 'sin.token@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(419, $response->status);
    assertSame($before, (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn());
});

test('02_crud', 'CRUD-16', 'El listado muestra un estado vacío cuando no hay coincidencias', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/aprendices?search=ZZZ_NO_EXISTE_999');
    assertSame(200, $response->status);
    assertContains('No encontramos aprendices con esos filtros', $response->body);
    assertContains('Limpiar filtros', $response->body);
});

// =====================================================================
// ACTIVIDAD 3 · API REST
// =====================================================================
test('03_api', 'API-01', 'GET /api/health responde JSON y confirma MySQL', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/health', null, ['Accept: application/json']);
    assertSame(200, $response->status);
    assertContains('application/json', (string) $response->header('content-type'));
    $json = $response->json();
    assertSame(true, $json['success']);
    assertSame('ok', $json['data']['status']);
    assertSame('connected', $json['data']['database']);
    assertTrue($json['data']['totals']['total'] >= 10, 'El health debe leer totales reales.');
});

test('03_api', 'API-02', 'GET /api/aprendices devuelve una lista JSON paginada', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices', null, ['Accept: application/json']);
    assertSame(200, $response->status);
    assertContains('application/json', (string) $response->header('content-type'));
    $json = $response->json();
    assertSame(true, $json['success']);
    assertTrue(is_array($json['data']));
    assertTrue(count($json['data']) >= 10);
    assertSame(1, $json['meta']['page']);
    assertTrue(isset($json['meta']['total']));
    assertTrue(isset($json['data'][0]['documento']));
});

test('03_api', 'API-03', 'La API filtra por estado y responde metadatos coherentes', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices?estado=Activo&per_page=100', null, ['Accept: application/json']);
    $json = $response->json();
    assertSame(200, $response->status);
    assertSame(true, $json['success']);
    assertSame('Activo', $json['meta']['filters']['estado']);
    foreach ($json['data'] as $item) {
        assertSame('Activo', $item['estado'], 'La API devolvió un estado distinto al filtrado.');
    }
});

test('03_api', 'API-04', 'GET /api/aprendices/{id} consulta un registro existente', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices/1', null, ['Accept: application/json']);
    assertSame(200, $response->status);
    $json = $response->json();
    assertSame(1, $json['data']['id']);
    assertSame('Laura Méndez', $json['data']['nombre']);
});

test('03_api', 'API-05', 'GET de un ID inexistente responde 404 JSON', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices/999999', null, ['Accept: application/json']);
    assertSame(404, $response->status);
    $json = $response->json();
    assertSame(false, $json['success']);
    assertContains('no encontrado', mb_strtolower($json['message']));
});

test('03_api', 'API-06', 'POST sin API key responde 401', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = apiRequest($http, 'POST', '/api/aprendices', [
        'documento' => '9910000001',
        'nombre' => 'Sin llave',
        'correo' => 'sinllave@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ], false);
    assertSame(401, $response->status);
    assertSame(false, $response->json()['success']);
});

test('03_api', 'API-07', 'POST con API key incorrecta responde 401', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $body = json_encode([
        'documento' => '9910000001',
        'nombre' => 'Llave incorrecta',
        'correo' => 'llave@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    $response = $http->request('POST', '/api/aprendices', $body, [
        'Content-Type: application/json',
        'X-API-Key: clave-incorrecta',
    ]);
    assertSame(401, $response->status);
});

test('03_api', 'API-08', 'POST con JSON inválido responde 400', function () use ($baseUrl): void {
    global $apiKey;
    $http = new TestHttp($baseUrl);
    $response = $http->request('POST', '/api/aprendices', '{"documento":', [
        'Content-Type: application/json',
        'X-API-Key: ' . $apiKey,
    ]);
    assertSame(400, $response->status);
    assertSame(false, $response->json()['success']);
});

test('03_api', 'API-09', 'POST sin Content-Type JSON responde 415', function () use ($baseUrl): void {
    global $apiKey;
    $http = new TestHttp($baseUrl);
    $response = $http->request('POST', '/api/aprendices', json_encode([
        'documento' => '9910000002',
        'nombre' => 'Content Type',
        'correo' => 'content@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]), ['X-API-Key: ' . $apiKey]);
    assertSame(415, $response->status);
});

test('03_api', 'API-10', 'POST con datos inválidos responde 422 y errores por campo', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = apiRequest($http, 'POST', '/api/aprendices', [
        'documento' => '123',
        'nombre' => '',
        'correo' => 'no-es-correo',
        'programa' => '',
        'estado' => 'Pendiente',
    ]);
    assertSame(422, $response->status);
    $json = $response->json();
    assertSame(false, $json['success']);
    assertTrue(isset($json['errors']['documento']));
    assertTrue(isset($json['errors']['correo']));
});

test('03_api', 'API-11', 'POST crea el registro y devuelve 201 con Location', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $response = apiRequest($http, 'POST', '/api/aprendices', [
        'documento' => TEST_DOC,
        'nombre' => 'Aprendiz API',
        'correo' => 'api.aprendiz@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(201, $response->status);
    $json = $response->json();
    assertSame(true, $json['success']);
    assertTrue(isset($json['data']['id']));
    assertTrue(str_contains((string) $response->header('location'), '/api/aprendices/'));
    assertTrue(dbRow($pdo, TEST_DOC) !== null, 'El registro de la API no está en MySQL.');
});

test('03_api', 'API-12', 'POST con documento duplicado responde 422', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $before = dbCount($pdo, TEST_DOC);
    $response = apiRequest($http, 'POST', '/api/aprendices', [
        'documento' => TEST_DOC,
        'nombre' => 'Duplicado API',
        'correo' => 'duplicado.api@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(422, $response->status);
    assertContains('Ya existe', $response->body);
    assertSame($before, dbCount($pdo, TEST_DOC));
});

test('03_api', 'API-13', 'PUT actualiza el registro con semántica REST real', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $row = dbRow($pdo, TEST_DOC);
    $response = apiRequest($http, 'PUT', '/api/aprendices/' . $row['id'], [
        'documento' => TEST_DOC,
        'nombre' => 'Aprendiz API Actualizado',
        'correo' => 'api.actualizado@correo.com',
        'programa' => 'Programación de Software',
        'estado' => 'Inactivo',
    ]);
    assertSame(200, $response->status);
    $json = $response->json();
    assertSame('Aprendiz API Actualizado', $json['data']['nombre']);
    $updated = dbRow($pdo, TEST_DOC);
    assertSame('Inactivo', $updated['estado']);
    assertSame('Programación de Software', $updated['programa']);
});

test('03_api', 'API-14', 'PUT de un ID inexistente responde 404', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = apiRequest($http, 'PUT', '/api/aprendices/999999', [
        'documento' => '9910000003',
        'nombre' => 'No existe',
        'correo' => 'noexiste@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]);
    assertSame(404, $response->status);
});

test('03_api', 'API-15', 'DELETE sin API key responde 401', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $row = dbRow($pdo, TEST_DOC);
    $response = apiRequest($http, 'DELETE', '/api/aprendices/' . $row['id'], null, false);
    assertSame(401, $response->status);
    assertTrue(dbRow($pdo, TEST_DOC) !== null);
});

test('03_api', 'API-16', 'DELETE elimina el registro y luego responde 404', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $row = dbRow($pdo, TEST_DOC);
    $response = apiRequest($http, 'DELETE', '/api/aprendices/' . $row['id']);
    assertSame(200, $response->status);
    assertSame(true, $response->json()['success']);
    assertSame(0, dbCount($pdo, TEST_DOC));

    $again = apiRequest($http, 'DELETE', '/api/aprendices/' . $row['id']);
    assertSame(404, $again->status);
});

test('03_api', 'API-17', 'Un método no permitido responde 405 con cabecera Allow', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('PUT', '/api/aprendices', null, ['Accept: application/json']);
    assertSame(405, $response->status);
    assertContains('GET', (string) $response->header('allow'));
    assertContains('POST', (string) $response->header('allow'));
});

test('03_api', 'API-18', 'Las respuestas incluyen cabeceras CORS y OPTIONS responde 204', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $options = $http->request('OPTIONS', '/api/aprendices');
    assertSame(204, $options->status);
    assertSame('*', $options->header('access-control-allow-origin'));

    $get = $http->request('GET', '/api/aprendices');
    assertSame('*', $get->header('access-control-allow-origin'));
});

// =====================================================================
// ACTIVIDAD 4 · INTEGRACIÓN WEB + API + MYSQL
// =====================================================================
test('04_integracion', 'INT-01', 'Un registro creado en la web se consulta por la API', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $id = webCreate($http, TEST_DOC_INTEGRATION, 'Integración Web', 'integracion.web@correo.com', 'ADSO', 'Activo');

    $api = apiRequest($http, 'GET', '/api/aprendices/' . $id);
    assertSame(200, $api->status);
    $json = $api->json();
    assertSame('Integración Web', $json['data']['nombre']);
    assertSame('integracion.web@correo.com', $json['data']['correo']);
    assertTrue(dbRow($pdo, TEST_DOC_INTEGRATION) !== null);
});

test('04_integracion', 'INT-02', 'Un registro creado por la API aparece en la vista web', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = apiRequest($http, 'POST', '/api/aprendices', [
        'documento' => TEST_DOC_ALT,
        'nombre' => 'Integración API',
        'correo' => 'integracion.api@correo.com',
        'programa' => 'Programación de Software',
        'estado' => 'Activo',
    ]);
    assertSame(201, $response->status);
    $id = (int) $response->json()['data']['id'];

    $show = $http->request('GET', '/aprendices/' . $id);
    assertSame(200, $show->status);
    assertContains('Integración API', $show->body);
    assertContains('integracion.api@correo.com', $show->body);
    assertTrue(dbRow($pdo, TEST_DOC_ALT) !== null);
});

test('04_integracion', 'INT-03', 'Una edición web se refleja en la API', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC_INTEGRATION);
    $edit = $http->request('GET', '/aprendices/' . $row['id'] . '/edit');
    $token = csrfToken($edit->body);
    $post = $http->request('POST', '/aprendices/' . $row['id'], [
        '_token' => $token,
        'documento' => TEST_DOC_INTEGRATION,
        'nombre' => 'Integración Web Editada',
        'correo' => 'integracion.editada@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Inactivo',
    ]);
    assertSame(302, $post->status);

    $api = apiRequest($http, 'GET', '/api/aprendices/' . $row['id']);
    $json = $api->json();
    assertSame('Integración Web Editada', $json['data']['nombre']);
    assertSame('Inactivo', $json['data']['estado']);
});

test('04_integracion', 'INT-04', 'Una actualización por API se refleja en la vista web', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC_ALT);
    $api = apiRequest($http, 'PUT', '/api/aprendices/' . $row['id'], [
        'documento' => TEST_DOC_ALT,
        'nombre' => 'Integración API Editada',
        'correo' => 'integracion.api.editada@correo.com',
        'programa' => 'Análisis y Desarrollo de Software',
        'estado' => 'Inactivo',
    ]);
    assertSame(200, $api->status);

    $show = $http->request('GET', '/aprendices/' . $row['id']);
    assertSame(200, $show->status);
    assertContains('Integración API Editada', $show->body);
    assertContains('Análisis y Desarrollo de Software', $show->body);
});

test('04_integracion', 'INT-05', 'El health de la API coincide con el total de MySQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    $api = $http->request('GET', '/api/health', null, ['Accept: application/json']);
    $json = $api->json();
    $dbTotal = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    assertSame($dbTotal, (int) $json['data']['totals']['total']);
    assertSame(
        (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE estado = 'Activo'")->fetchColumn(),
        (int) $json['data']['totals']['activos']
    );
});

test('04_integracion', 'INT-06', 'Una eliminación por API desaparece de la web', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $row = dbRow($pdo, TEST_DOC_ALT);
    $delete = apiRequest($http, 'DELETE', '/api/aprendices/' . $row['id']);
    assertSame(200, $delete->status);

    $show = $http->request('GET', '/aprendices/' . $row['id']);
    assertSame(404, $show->status);
    assertSame(0, dbCount($pdo, TEST_DOC_ALT));
});

test('04_integracion', 'INT-07', 'La web puede usar POST de la API con la sesión autenticada', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('POST', '/api/aprendices', json_encode([
        'documento' => TEST_DOC_ALT,
        'nombre' => 'Sesión Web API',
        'correo' => 'sesion.web@correo.com',
        'programa' => 'ADSO',
        'estado' => 'Activo',
    ]), [
        'Content-Type: application/json',
        'Accept: application/json',
    ]);
    assertSame(201, $response->status);
    assertTrue(dbRow($pdo, TEST_DOC_ALT) !== null);

    $delete = apiRequest($http, 'DELETE', '/api/aprendices/' . $response->json()['data']['id']);
    assertSame(200, $delete->status);
});

// =====================================================================
// ACTIVIDAD 5 · REPORTES
// =====================================================================
$pdo->exec(
    "DELETE FROM aprendices WHERE documento IN ('" .
    implode("','", [TEST_DOC, TEST_DOC_ALT, TEST_DOC_INJECTION, TEST_DOC_INTEGRATION]) .
    "')"
);

test('05_reportes', 'REP-01', 'El reporte web muestra columnas y totales reales', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes');
    assertSame(200, $response->status);
    assertContains('Reporte de aprendices', $response->body);
    assertContains('Documento', $response->body);
    assertContains('Nombre', $response->body);
    assertContains('Correo', $response->body);
    assertContains('Programa', $response->body);
    assertContains('Estado', $response->body);
    assertContains('Total general', $response->body);

    $dbTotal = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    assertContains((string) $dbTotal, $response->body);
});

test('05_reportes', 'REP-02', 'El filtro por estado actualiza datos y totales', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes?estado=Inactivo');
    assertSame(200, $response->status);
    assertContains('Estado: Inactivo', $response->body);
    assertContains('Diana Ruiz', $response->body);
    assertNotContains('Laura Méndez', $response->body);

    $dbInactive = (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE estado = 'Inactivo'")->fetchColumn();
    assertContains('Registros filtrados', $response->body);
    assertContains((string) $dbInactive, $response->body);
});

test('05_reportes', 'REP-03', 'El filtro por programa se aplica en MySQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes?programa=' . urlencode('ADSO'));
    assertSame(200, $response->status);
    assertContains('Programa: ADSO', $response->body);
    assertContains('Laura Méndez', $response->body);
    assertNotContains('Juan Gómez', $response->body);

    $dbAdso = (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE programa = 'ADSO'")->fetchColumn();
    assertContains('Registros filtrados', $response->body);
    assertContains((string) $dbAdso, $response->body);
});

test('05_reportes', 'REP-04', 'La búsqueda del reporte filtra por documento o nombre', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes?search=Laura');
    assertSame(200, $response->status);
    assertContains('Búsqueda:', $response->body);
    assertContains('Laura', $response->body);
    assertContains('Laura Méndez', $response->body);
    assertNotContains('Carlos Pérez', $response->body);
});

test('05_reportes', 'REP-05', 'El reporte muestra estado vacío si no hay coincidencias', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes?search=ZZZ_NO_EXISTE_999');
    assertSame(200, $response->status);
    assertContains('No hay registros para este reporte', $response->body);
});

test('05_reportes', 'REP-06', 'La exportación CSV descarga datos y totales con UTF-8', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes/exportar');
    assertSame(200, $response->status);
    assertContains('text/csv', (string) $response->header('content-type'));
    assertContains('attachment', (string) $response->header('content-disposition'));
    assertTrue(str_starts_with($response->body, "\xEF\xBB\xBF"), 'El CSV debe incluir BOM UTF-8.');
    assertContains('Documento;Nombre;Correo;Programa;Estado', $response->body);
    assertContains('Laura Méndez', $response->body);
    assertContains('"Total registros";' . (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn(), $response->body);
});

test('05_reportes', 'REP-07', 'La exportación CSV respeta los filtros', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes/exportar?estado=Inactivo');
    assertSame(200, $response->status);
    assertContains('Diana Ruiz', $response->body);
    assertNotContains('Laura Méndez', $response->body);
    $dbInactive = (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE estado = 'Inactivo'")->fetchColumn();
    assertContains('"Total registros";' . $dbInactive, $response->body);
});

test('05_reportes', 'REP-08', 'La vista imprimible contiene los datos y metadatos del reporte', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes/imprimir?programa=' . urlencode('ADSO'));
    assertSame(200, $response->status);
    assertContains('Reporte general de aprendices', $response->body);
    assertContains('Plan de Mejoramiento ADSO', $response->body);
    assertContains('Programa: ADSO', $response->body);
    assertContains('Laura Méndez', $response->body);
    assertContains('window.print()', $response->body);
    assertContains('Total general', $response->body);
});

test('05_reportes', 'REP-09', 'Los totales del reporte coinciden con las consultas SQL', function () use ($baseUrl, $pdo): void {
    $http = new TestHttp($baseUrl);
    login($http);
    $response = $http->request('GET', '/reportes');
    $total = (int) $pdo->query('SELECT COUNT(*) FROM aprendices')->fetchColumn();
    $activos = (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE estado = 'Activo'")->fetchColumn();
    $inactivos = (int) $pdo->query("SELECT COUNT(*) FROM aprendices WHERE estado = 'Inactivo'")->fetchColumn();
    assertContains('Total: <strong>' . $total . '</strong>', $response->body);
    assertContains('Activos: <strong>' . $activos . '</strong>', $response->body);
    assertContains('Inactivos: <strong>' . $inactivos . '</strong>', $response->body);
});

// =====================================================================
// ACTIVIDAD 6 · MOVIL (validación del contrato que consume Android)
// =====================================================================
test('06_movil', 'MOV-01', 'La API entrega el contrato JSON requerido por Kotlin', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices?per_page=100', null, ['Accept: application/json']);
    assertSame(200, $response->status);
    $json = $response->json();
    assertSame(true, $json['success']);
    assertTrue(is_array($json['data']), 'La clave data debe ser una lista.');

    $required = ['id', 'documento', 'nombre', 'correo', 'programa', 'estado'];
    foreach ($json['data'] as $item) {
        foreach ($required as $field) {
            assertTrue(array_key_exists($field, $item), 'Falta el campo ' . $field . ' en el contrato móvil.');
        }
    }
});

test('06_movil', 'MOV-02', 'El endpoint es accesible desde la red local y documenta 10.0.2.2', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices/1', null, ['Accept: application/json']);
    assertSame(200, $response->status);

    $androidConfig = dirname(__DIR__) . '/mobile/PlanMejoraAdso/app/src/main/java/com/sena/planmejoraadso/data/ApiConfig.kt';
    if (is_file($androidConfig)) {
        $source = (string) file_get_contents($androidConfig);
        assertContains('10.0.2.2', $source, 'La configuración Android debe apuntar al host del emulador.');
    }
});

test('06_movil', 'MOV-03', 'La API responde con el registro real esperado por la pantalla Android', function () use ($baseUrl): void {
    $http = new TestHttp($baseUrl);
    $response = $http->request('GET', '/api/aprendices?estado=Activo&per_page=100', null, ['Accept: application/json']);
    assertSame(200, $response->status);
    $json = $response->json();
    $names = array_map(static fn (array $item): string => (string) $item['nombre'], $json['data']);
    assertTrue(in_array('Laura Méndez', $names, true), 'La pantalla Android debe poder listar aprendices activos.');
});

// =====================================================================
// RESULTADOS Y EVIDENCIAS
// =====================================================================
$finishedAt = date('Y-m-d H:i:s');
$total = count($results);
$passed = count(array_filter($results, static fn (array $row): bool => $row['status'] === 'PASS'));
$failed = $total - $passed;

$evidenceRoot = dirname(__DIR__) . '/evidencias';
$activities = [
    '01_autenticacion' => 'Actividad 1 · Autenticación',
    '02_crud' => 'Actividad 2 · CRUD',
    '03_api' => 'Actividad 3 · API REST',
    '04_integracion' => 'Actividad 4 · Integración',
    '05_reportes' => 'Actividad 5 · Reportes',
    '06_movil' => 'Actividad 6 · Móvil',
];

foreach (array_keys($activities) as $activity) {
    if (!is_dir($evidenceRoot . '/' . $activity)) {
        mkdir($evidenceRoot . '/' . $activity, 0775, true);
    }
}

foreach ($activities as $activity => $label) {
    $rows = array_values(array_filter($results, static fn (array $row): bool => $row['activity'] === $activity));
    $lines = [
        'PLAN DE MEJORAMIENTO ADSO',
        $label,
        'Ejecución: ' . $startedAt . ' a ' . $finishedAt,
        'Servidor: ' . $baseUrl,
        'Total: ' . count($rows) . ' pruebas',
        '',
    ];

    foreach ($rows as $row) {
        $lines[] = '[' . $row['status'] . '] ' . $row['id'] . ' · ' . $row['description'];
        if (isset($row['error'])) {
            $lines[] = '        Error: ' . $row['error'];
        }
    }

    if ($rows === []) {
        $lines[] = 'No se ejecutaron pruebas para esta actividad.';
    }

    file_put_contents($evidenceRoot . '/' . $activity . '/resultados_pruebas.txt', implode(PHP_EOL, $lines) . PHP_EOL);
}

$summary = [
    'started_at' => $startedAt,
    'finished_at' => $finishedAt,
    'base_url' => $baseUrl,
    'total' => $total,
    'passed' => $passed,
    'failed' => $failed,
    'results' => $results,
];
file_put_contents(
    dirname(__DIR__) . '/storage/test-results.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);
file_put_contents(
    dirname(__DIR__) . '/evidencias/resultados_consolidados.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);

// Limpieza de cualquier registro temporal que haya quedado.
$pdo->exec(
    "DELETE FROM aprendices WHERE documento IN ('" .
    implode("','", [TEST_DOC, TEST_DOC_ALT, TEST_DOC_INJECTION, TEST_DOC_INTEGRATION, '9900000001', '9901112223']) .
    "')"
);

echo PHP_EOL;
echo 'Total: ' . $total . ' · Aprobadas: ' . $passed . ' · Fallidas: ' . $failed . PHP_EOL;
echo 'Resultados: evidencias/*/resultados_pruebas.txt' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
