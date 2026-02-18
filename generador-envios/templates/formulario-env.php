<div class="ge-formulario-container">
    <h2>Generación de Documento de Envío</h2>

    <form method="POST" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>"> 
        <input type="hidden" name="action" value="ge_manejar_envio_post">
        
        <label for="ge_nombre">Nombre *</label>
        <input type="text" id="ge_nombre" name="ge_nombre" required>

        <label for="ge_apellido">Apellido *</label>
        <input type="text" id="ge_apellido" name="ge_apellido" required>

        <label for="ge_tracking_id">ID de Tracking (Automático si se deja vacío)</label>
        <input type="text" id="ge_tracking_id" name="ge_tracking_id">

        <label for="ge_direccion_salida">Dirección Exacta de Salida *</label>
        <textarea id="ge_direccion_salida" name="ge_direccion_salida" rows="3" required></textarea>

        <label for="ge_direccion_destino">Dirección Exacta a donde se dirige *</label>
        <textarea id="ge_direccion_destino" name="ge_direccion_destino" rows="3" required></textarea>

        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
            <div class="ge-fieldset" style="flex: 1;">
                <label for="ge_alto">Alto (cm) *</label>
                <input type="number" id="ge_alto" name="ge_alto" min="1" required>
            </div>

            <div class="ge-fieldset" style="flex: 1;">
                <label for="ge_ancho">Ancho (cm) *</label>
                <input type="number" id="ge_ancho" name="ge_ancho" min="1" required>
            </div>
            
            <div class="ge-fieldset" style="flex: 1;">
                <label for="ge_peso">Peso (kg) *</label>
                <input type="number" id="ge_peso" name="ge_peso" step="0.01" min="0.1" required>
            </div>
        </div>
        <label for="ge_correo_remitente">Tu Correo Electrónico (Remitente) *</label>
        <input type="email" id="ge_correo_remitente" name="ge_correo_remitente" required>

        <label for="ge_correo_alternativo">Correo Electrónico Alternativo (Destinatario) *</label>
        <input type="email" id="ge_correo_alternativo" name="ge_correo_alternativo" required>
        
        <br>
        
        <?php wp_nonce_field( 'ge_envio_seguridad', 'ge_envio_nonce' ); ?>
        
        <input type="hidden" name="ge_enviar_formulario" value="1">

        <button type="submit" name="ge_submit">Generar y Enviar Documento</button>
    </form>
</div>