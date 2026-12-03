package com.sena.planmejoraadso.ui

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.sena.planmejoraadso.R
import com.sena.planmejoraadso.data.Aprendiz
import com.sena.planmejoraadso.databinding.ItemAprendizBinding

class AprendizAdapter : ListAdapter<Aprendiz, AprendizAdapter.AprendizViewHolder>(DIFF_CALLBACK) {

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): AprendizViewHolder {
        val binding = ItemAprendizBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return AprendizViewHolder(binding)
    }

    override fun onBindViewHolder(holder: AprendizViewHolder, position: Int) {
        holder.bind(getItem(position))
    }

    class AprendizViewHolder(
        private val binding: ItemAprendizBinding
    ) : RecyclerView.ViewHolder(binding.root) {

        fun bind(aprendiz: Aprendiz) {
            val context = binding.root.context
            val isActive = aprendiz.estado.equals("Activo", ignoreCase = true)

            binding.textAvatar.text = initialsOf(aprendiz.nombre)
            binding.textNombre.text = aprendiz.nombre
            binding.textDetalle.text = context.getString(
                R.string.item_detail,
                aprendiz.documento,
                aprendiz.programa
            )
            binding.textEstado.setText(if (isActive) R.string.status_active else R.string.status_inactive)
            binding.textEstado.setBackgroundResource(
                if (isActive) R.drawable.bg_status_active else R.drawable.bg_status_inactive
            )
            binding.textEstado.setTextColor(
                ContextCompat.getColor(
                    context,
                    if (isActive) R.color.sena_green_dark else R.color.sena_inactive_text
                )
            )
        }

        private fun initialsOf(name: String): String {
            val initials = name
                .trim()
                .split(Regex("\\s+"))
                .filter { it.isNotBlank() }
                .take(2)
                .mapNotNull { it.firstOrNull()?.uppercaseChar() }
                .joinToString("")

            return initials.ifBlank { "?" }
        }
    }

    companion object {
        private val DIFF_CALLBACK = object : DiffUtil.ItemCallback<Aprendiz>() {
            override fun areItemsTheSame(oldItem: Aprendiz, newItem: Aprendiz): Boolean {
                return oldItem.id == newItem.id
            }

            override fun areContentsTheSame(oldItem: Aprendiz, newItem: Aprendiz): Boolean {
                return oldItem == newItem
            }
        }
    }
}
