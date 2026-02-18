<?php

// Maneja el procesamiento del formulario de envíos, generación de PDF y envío de correos electrónicos.
use Dompdf\Dompdf;
use Dompdf\Options;

// Incluir el autoload de Composer para Dompdf
require_once GENERADOR_ENVIOS_PATH . 'vendor/autoload.php'; 

/**
 * @return 'ge_manejar_envio_post' Maneja la solicitud POST del formulario de envíos.
 */
function ge_manejar_envio_post() {

	if ( ! isset( $_POST['ge_enviar_formulario'] ) ) {
		return;
	}

	if ( ! isset( $_POST['ge_envio_nonce'] ) || ! wp_verify_nonce( $_POST['ge_envio_nonce'], 'ge_envio_seguridad' ) ) {
		wp_die( 'Error de seguridad. Por favor, intenta nuevamente.' );
	}

	$nombre              = sanitize_text_field( $_POST['ge_nombre'] );
	$apellido            = sanitize_text_field( $_POST['ge_apellido'] );
	$tracking_id         = sanitize_text_field( $_POST['ge_tracking_id'] );
	$direccion_salida    = sanitize_textarea_field( $_POST['ge_direccion_salida'] );
	$direccion_destino   = sanitize_textarea_field( $_POST['ge_direccion_destino'] );
	$alto                = floatval( $_POST['ge_alto'] );
	$ancho               = floatval( $_POST['ge_ancho'] );
	$peso                = floatval( $_POST['ge_peso'] );
	$correo_remitente    = sanitize_email( $_POST['ge_correo_remitente'] );
	$correo_alternativo  = sanitize_email( $_POST['ge_correo_alternativo'] );


	if ( empty( $tracking_id ) ) {
		$tracking_id = 'TRK' . strtoupper( wp_generate_password( 8, false, false ) );
	}


	$options = new Options();
	$dompdf = new Dompdf( $options );

	$html = '
	<html>
	<head>
		<style>
			@page { size: 400px 400px; margin: 0; }
			body {
				font-family: Arial, sans-serif;
				padding: 15px;
				margin: 0;
				width: 370px;
				height: 370px;
				border: 2px solid #333;
				box-sizing: border-box;
			}
			.header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 10px; }
			.section { margin-bottom: 15px; }
			strong { font-weight: bold; }
			.tracking { font-size: 1.6em; font-weight: bold; color: #007bff; text-align: center; margin-top: 5px; padding: 5px; border: 1px dashed #007bff;}
			.dim { font-size: 0.9em; margin-top: 5px; }
		</style>
	</head>
	<body>
		<div class="header">
			<h4>DOCUMENTO DE ENVÍO | ' . get_bloginfo( 'name' ) . '</h4>
		</div>

		<p class="tracking">ID: ' . esc_html( $tracking_id ) . '</p>

		<div class="section">
			<p><strong>Remitente:</strong> ' . esc_html( $nombre ) . ' ' . esc_html( $apellido ) . '</p>
			<p><strong>Salida:</strong> ' . esc_html( $direccion_salida ) . '</p>
		</div>

		<div class="section">
			<p><strong>Destino:</strong> ' . esc_html( $direccion_destino ) . '</p>
		</div>

		<div class="section dim">
			<p><strong>Dimensiones:</strong> Alto: ' . $alto . 'cm x Ancho: ' . $ancho . 'cm</p>
			<p><strong>Peso:</strong> ' . $peso . ' kg</p>
		</div>
	</body>
	</html>';

	$dompdf->loadHtml( $html );
	$customPaper = array( 0, 0, 400, 400 );
	$dompdf->setPaper( $customPaper );

	$dompdf->render();

	$pdf_output = $dompdf->output();
	$pdf_filename = 'Envio-' . $tracking_id . '.pdf';
	$upload_dir = wp_upload_dir();
	$pdf_filepath = $upload_dir['path'] . '/' . $pdf_filename;

	file_put_contents( $pdf_filepath, $pdf_output );

	$asunto = 'Su Documento de Envío | Tracking ID: ' . $tracking_id;
	$cuerpo_mensaje = '<p>Estimado(a) ' . esc_html( $nombre ) . ' ' . esc_html( $apellido ) . ',</p>
						<p>Adjunto encontrará el documento de envío generado, incluyendo su ID de tracking **' . esc_html( $tracking_id ) . '** y los detalles del paquete.</p>
						<p>Gracias por usar nuestros servicios.</p>';

	$adjuntos = array( $pdf_filepath );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );

	wp_mail( $correo_remitente, $asunto, $cuerpo_mensaje, $headers, $adjuntos );
	wp_mail( $correo_alternativo, $asunto, $cuerpo_mensaje, $headers, $adjuntos );

	if ( file_exists( $pdf_filepath ) ) {
		unlink( $pdf_filepath );
	}

	wp_safe_redirect( add_query_arg( 'envio_exitoso', '1', wp_get_referer() ) );
	exit;
}

add_action( 'admin_post_nopriv_ge_manejar_envio_post', 'ge_manejar_envio_post' );
add_action( 'admin_post_ge_manejar_envio_post', 'ge_manejar_envio_post' );
