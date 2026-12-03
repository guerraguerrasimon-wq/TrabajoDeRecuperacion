package com.sena.planmejoraadso

import android.os.Bundle
import android.view.View
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.sena.planmejoraadso.data.ApiConfig
import com.sena.planmejoraadso.data.Aprendiz
import com.sena.planmejoraadso.data.AprendizRepository
import com.sena.planmejoraadso.databinding.ActivityMainBinding
import com.sena.planmejoraadso.ui.AprendizAdapter
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Pantalla principal: lista los aprendices consumidos desde la API REST.
 */
class MainActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMainBinding
    private val adapter = AprendizAdapter()
    private val repository = AprendizRepository()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        configureList()
        configureActions()
        binding.textEndpoint.text = getString(R.string.endpoint_label, ApiConfig.APRENDICES_URL)

        loadAprendices()
    }

    private fun configureList() {
        binding.recyclerAprendices.layoutManager = LinearLayoutManager(this)
        binding.recyclerAprendices.adapter = adapter
        binding.recyclerAprendices.setHasFixedSize(true)

        binding.swipeRefresh.setColorSchemeResources(R.color.sena_green, R.color.sena_green_dark)
        binding.swipeRefresh.setOnRefreshListener {
            loadAprendices(fromSwipe = true)
        }
    }

    private fun configureActions() {
        binding.buttonRefresh.setOnClickListener { loadAprendices() }
        binding.buttonRetry.setOnClickListener { loadAprendices() }
        binding.buttonEmptyRefresh.setOnClickListener { loadAprendices() }
    }

    private fun loadAprendices(fromSwipe: Boolean = false) {
        if (!fromSwipe) {
            showLoading()
        }

        binding.buttonRefresh.isEnabled = false
        binding.buttonRefresh.alpha = 0.6f

        lifecycleScope.launch {
            runCatching { repository.getAprendices() }
                .onSuccess { aprendices -> render(aprendices) }
                .onFailure { error ->
                    showError(
                        error.message ?: getString(R.string.error_default)
                    )
                }

            binding.buttonRefresh.isEnabled = true
            binding.buttonRefresh.alpha = 1f
        }
    }

    private fun showLoading() {
        binding.swipeRefresh.isRefreshing = false
        binding.swipeRefresh.visibility = View.GONE
        binding.emptyState.visibility = View.GONE
        binding.errorState.visibility = View.GONE
        binding.loadingState.visibility = View.VISIBLE

        binding.textCount.text = getString(R.string.loading_message)
        binding.textUpdated.text = getString(R.string.loading_message)
    }

    private fun render(aprendices: List<Aprendiz>) {
        binding.loadingState.visibility = View.GONE
        binding.swipeRefresh.isRefreshing = false
        adapter.submitList(aprendices)

        binding.textCount.text = resources.getQuantityString(
            R.plurals.records_count,
            aprendices.size,
            aprendices.size
        )
        binding.textUpdated.text = getString(
            R.string.updated_at,
            SimpleDateFormat("HH:mm:ss", Locale("es", "CO")).format(Date())
        )

        if (aprendices.isEmpty()) {
            binding.swipeRefresh.visibility = View.GONE
            binding.emptyState.visibility = View.VISIBLE
            binding.errorState.visibility = View.GONE
        } else {
            binding.swipeRefresh.visibility = View.VISIBLE
            binding.emptyState.visibility = View.GONE
            binding.errorState.visibility = View.GONE
        }
    }

    private fun showError(message: String) {
        binding.loadingState.visibility = View.GONE
        binding.swipeRefresh.isRefreshing = false
        binding.swipeRefresh.visibility = View.GONE
        binding.emptyState.visibility = View.GONE
        binding.errorState.visibility = View.VISIBLE

        binding.textError.text = message
        binding.textCount.text = getString(R.string.summary_unavailable)
        binding.textUpdated.text = getString(R.string.error_default)
    }
}
