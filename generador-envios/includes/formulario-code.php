<?php
/**
 * @return string Genera el código HTML del formulario de envíos con animación de carga.
 */
function formulario_code() {
    ob_start();

    // La constante GENERADOR_ENVIOS_URL debe estar definida en el plugin principal.
    $box_image_url = defined('GENERADOR_ENVIOS_URL') ? GENERADOR_ENVIOS_URL . 'img/box1.webp' : '';
    $header_image_url = defined('GENERADOR_ENVIOS_URL') ? GENERADOR_ENVIOS_URL . 'img/use2.webp' : '';
?>

<div id="form-container" class="generador-envios-form-container">

    <!-- 1. Contenedor de la Animación de Carga -->
    <div id="loader-container">
        <img src="<?php echo esc_url($box_image_url); ?>" alt="Cargando..." class="bouncing-box">
    </div>

    <!-- 2. Contenido del Formulario (inicialmente oculto) -->
    <div id="form-wrapper" style="display: none;">

        <form id="generador-envios-form" novalidate>
     <div class="form-header-container">
                <div class="header-content">
                    <h1>DATOS DE ENVÍO</h1>
                    <p>Completa los campos para calcular el costo de tu envío</p>
                </div>
                <div class="header-image">
                    <img src="<?php echo esc_url($header_image_url); ?>" alt="Package">
                </div>
            </div>
         <div class="form-content-wrapper">
            
            <div class="form-section">
                <h3>Datos del destinatario</h3>
                <div class="form-group-row">
                    <div class="form-group">
                        <label for="origen_nombre_completo">Nombre Completo</label>
                        <input type="text" id="origen_nombre_completo" name="origen_nombre_completo" required>
                    </div>
                    <div class="form-group">
                        <label for="origen_email">Email</label>
                        <input type="email" id="origen_email" name="origen_email" required>
                    </div>
                <div class="form-group">
                      <label for="origen_telefono">Teléfono</label>
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <select class="form-control" id="origen_telefono_codigo" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                            <option value="+1" data-image="us.png">+1</option>
                            <option value="+52" data-image="mx.png">+52</option>
                            <option value="+57" data-image="co.png">+57</option>
                            <option value="+51" data-image="pe.png">+51</option>
                            <option value="+54" data-image="ar.png">+54</option>
                            <option value="+56" data-image="cl.png">+56</option>
                            <option value="+58" data-image="ve.png">+58</option>
                            <option value="+593" data-image="ec.png">+593</option>
                          </select>
                        </div>
                        <input type="tel" class="form-control" id="origen_telefono_numero" required>
                      </div>
                      <input type="hidden" id="origen_telefono" name="origen_telefono">
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-section">
                    <h3>Origen del paquete</h3>
                    <div class="form-group">
                        <label for="origen_direccion">Dirección</label>
                        <input type="text" id="origen_direccion" name="origen_direccion" required>
                    </div>
                    <div class="form-group">
                        <label for="origen_ciudad">Ciudad</label>
                        <input type="text" id="origen_ciudad" name="origen_ciudad" required>
                    </div>
               <div class="form-group">
                      <label for="origen_estado">Estado</label>
                      <select class="form-control" id="origen_estado" name="origen_estado" required>
                        <option value="">Seleccione un estado</option>
                        <option value="AL">Alabama</option>
                        <option value="AK">Alaska</option>
                        <option value="AZ">Arizona</option>
                        <option value="AR">Arkansas</option>
                        <option value="CA">California</option>
                        <option value="CO">Colorado</option>
                        <option value="CT">Connecticut</option>
                        <option value="DE">Delaware</option>
                        <option value="FL">Florida</option>
                        <option value="GA">Georgia</option>
                        <option value="HI">Hawaii</option>
                        <option value="ID">Idaho</option>
                        <option value="IL">Illinois</option>
                        <option value="IN">Indiana</option>
                        <option value="IA">Iowa</option>
                        <option value="KS">Kansas</option>
                        <option value="KY">Kentucky</option>
                        <option value="LA">Louisiana</option>
                        <option value="ME">Maine</option>
                        <option value="MD">Maryland</option>
                        <option value="MA">Massachusetts</option>
                        <option value="MI">Michigan</option>
                        <option value="MN">Minnesota</option>
                        <option value="MS">Mississippi</option>
                        <option value="MO">Missouri</option>
                        <option value="MT">Montana</option>
                        <option value="NE">Nebraska</option>
                        <option value="NV">Nevada</option>
                        <option value="NH">New Hampshire</option>
                        <option value="NJ">New Jersey</option>
                        <option value="NM">New Mexico</option>
                        <option value="NY">New York</option>
                        <option value="NC">North Carolina</option>
                        <option value="ND">North Dakota</option>
                        <option value="OH">Ohio</option>
                        <option value="OK">Oklahoma</option>
                        <option value="OR">Oregon</option>
                        <option value="PA">Pennsylvania</option>
                        <option value="RI">Rhode Island</option>
                        <option value="SC">South Carolina</option>
                        <option value="SD">South Dakota</option>
                        <option value="TN">Tennessee</option>
                        <option value="TX">Texas</option>
                        <option value="UT">Utah</option>
                        <option value="VT">Vermont</option>
                        <option value="VA">Virginia</option>
                        <option value="WA">Washington</option>
                        <option value="WV">West Virginia</option>
                        <option value="WI">Wisconsin</option>
                        <option value="WY">Wyoming</option>
                      </select>
                    </div>
                    <div class="form-group">
                        <label for="origen_cp">Código Postal</label>
                        <input type="text" id="origen_cp" name="origen_cp" required>
                    </div>
                </div>

                 <div class="form-section">
                    <h3>Destino del paquete</h3>
                    <div class="form-group">
                        <label for="destinatario_pais">País de Destino:</label>
                        <select id="destinatario_pais" name="destinatario_pais" required>
                              <option value="PERÚ" data-image="peruflag.png" selected>PERÚ</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="destinatario_direccion">Dirección:</label>
                        <input type="text" id="destinatario_direccion" name="destinatario_direccion" required>
                    </div>
                    <div class="form-group">
                        <label for="destinatario_ciudad">Distrito:</label>
                        <input type="text" id="destinatario_ciudad" name="destinatario_ciudad" required>
                    </div>
                    <div class="form-group">
                        <label for="destinatario_estado">Departamento o Provincia:</label>
                        <input type="text" id="destinatario_estado" name="destinatario_estado" required>
                    </div>
                    <div class="form-group">
                        <label for="destinatario_cp">Código Postal:</label>
                        <input type="text" id="destinatario_cp" name="destinatario_cp" required>
                    </div>
                </div>
            </div>

             <div id="package-details" class="form-section">
                <h3>Detalles del Paquete</h3>
                <div class="form-group">
                    <label for="box_type">Tipo de Caja</label>
                    <select id="box_type" name="box_type" class="form-select">
                        <option value="custom" selected>Personalizado</option>
                        <option value="small">Caja Pequeña</option>
                        <option value="medium">Caja Mediana</option>
                        <option value="large">Caja Grande</option>
                    </select>
                    <small id="box-dimensions-info" class="form-text text-muted" style="display: none;"></small>
                    <small id="box-disclaimer-info" class="form-text text-muted" style="display: none;">* Estas son las dimensiones predeterminadas de las cajas de Home Depot.</small>
                </div>
             <div id="custom-dimensions" class="form-group-row">
                    <div class="form-group">
                        <label for="largo">Largo (in)</label>
                        <input type="text" inputmode="decimal" id="largo" name="largo" placeholder="Largo" required>
                        <small class="form-text text-muted">Dimensión en pulgadas (máx. 60 in)</small>
                    </div>
                    <div class="form-group">
                        <label for="ancho">Ancho (in)</label>
                        <input type="text" inputmode="decimal" id="ancho" name="ancho" placeholder="Ancho" required>
                        <small class="form-text text-muted">Dimensión en pulgadas (máx. 60 in)</small>
                    </div>
                    <div class="form-group">
                        <label for="alto">Alto (in)</label>
                        <input type="text" inputmode="decimal" id="alto" name="alto" placeholder="Alto" required>
                        <small class="form-text text-muted">Dimensión en pulgadas (máx. 60 in)</small>
                    </div>
                </div>
                <div class="form-group-row">
                    <div class="form-group">
                        <label for="peso">Peso</label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" id="peso" name="peso" placeholder="Peso" required>
                            <select id="unidad_peso" name="unidad_peso" class="form-select" required>
                                <option value="kg" selected>kg</option>
                                <option value="lb">lb</option>
                            </select>
                        </div>
                         <small id="peso-helper-text" class="form-text text-muted">Peso en libras o kilogramos (máx. 30 kg para cajas personalizadas)</small>
                    </div>
                    <div class="form-group">
                        <label for="valor_declarado">Valor Declarado (USD)</label>
                        <div class="input-group">
                             <span class="input-group-prepend">
                                <span class="input-group-text">$</span>
                            </span>
                            <input type="text" inputmode="decimal" id="valor_declarado" name="valor_declarado" placeholder="Valor" required>
                        </div>
                        <small class="form-text text-muted">Valor en USD (max. 200 USD)</small>
                    </div>
                </div>
            </div>

            <div class="form-footer-primero">
                <button type="submit" id="calcular-envio" class="btn btn-primary">Calcular Envío</button>
            </div>
        </div>    
        </form>

       <div id="shipping-result" style="display:none;">
        <div class="form-content-wrapper">
             <h3 id="resumen-envio-titulo"></h3>
            <p>Revisar que toda su información este correcta para quien recibe en Perú.</p>
            <div class="results-columns">
                <div class="results-column">
                    <h4>Origen</h4>
                    <p><strong>Dirección:</strong> <span id="origen-direccion-previo"></span></p>
                    <p><strong>Ciudad:</strong> <span id="origen-ciudad-previo"></span></p>
                    <p><strong>Estado:</strong> <span id="origen-estado-previo"></span></p>
                    <p><strong>CP:</strong> <span id="origen-cp-previo"></span></p>
                </div>
              <div class="results-column">
                    <h4>Destino</h4>
                  <p><strong>País:</strong> <span id="destino-pais-previo"></span></p>
                    <p><strong>Dirección:</strong> <span id="destino-direccion-previo"></span></p>
                    <p><strong>Ciudad:</strong> <span id="destino-ciudad-previo"></span></p>
                    <p><strong>Estado:</strong> <span id="destino-estado-previo"></span></p>
                    <p><strong>CP:</strong> <span id="destino-cp-previo"></span></p>
                </div>
            </div>
            <div class="result-preview">

            <h4>Detalles del Paquete</h4>
             <p><strong>Peso:</strong> <span id="peso-previo"></span></p>
            <p><strong>Dimensiones:</strong> Largo: <span id="largo-previo"></span>in x Ancho: <span id="ancho-previo"></span>in x Alto: <span id="alto-previo"></span>in</p>
            <p><strong>Valor Declarado:</strong> $<span id="valor-declarado-previo"></span></p>
            
            <h4>Costo del Envío</h4>
            <!-- <p><strong>Peso Facturable:</strong> <span id="billable-weight-display"></span> lbs</p> -->
            <p><strong>Costo Estimado:</strong> $<span id="estimated-cost"></span></p>
            <p id="result-message"></p>

              <div class="form-footer">
                <button type="button" id="editar-pedido" class="button-secondary">Editar Pedido</button>
                <button type="button" id="generar-etiqueta" class="button-checkout">
    Pagar y Generar Etiqueta
</button>
            </div>

            <form id="generar-etiqueta-form">
                <input type="hidden" name="action" value="generar_etiqueta">
                <?php wp_nonce_field('mi_calculo_nonce', 'mi_calculo_nonce_field_etiqueta'); ?>
                <input type="hidden" id="costo_estimado_hidden" name="costo_estimado">
                <input type="hidden" id="valor_declarado_hidden" name="valor_declarado">
                <input type="hidden" id="origen_nombre_completo_hidden" name="origen_nombre_completo">
                <input type="hidden" id="origen_direccion_hidden" name="origen_direccion">
                <input type="hidden" id="origen_ciudad_hidden" name="origen_ciudad">
                <input type="hidden" id="origen_estado_hidden" name="origen_estado">
                <input type="hidden" id="origen_cp_hidden" name="origen_cp">
                <input type="hidden" id="origen_telefono_hidden" name="origen_telefono">
                <input type="hidden" id="origen_email_hidden" name="origen_email">
              <input type="hidden" id="destinatario_direccion_hidden" name="destinatario_direccion">
                <input type="hidden" id="destinatario_ciudad_hidden" name="destinatario_ciudad">
                <input type="hidden" id="destinatario_estado_hidden" name="destinatario_estado">
                <input type="hidden" id="destinatario_cp_hidden" name="destinatario_cp">
                <input type="hidden" id="destinatario_pais_hidden" name="destinatario_pais">
                <input type="hidden" id="destinatario_telefono_hidden" name="destinatario_telefono">
                <input type="hidden" id="destinatario_email_hidden" name="destinatario_email">
    
            </form>
        </div>
        </div> <!-- Cierre de #shipping-result -->
    </div> <!-- Cierre de #form-wrapper -->
</div> <!-- Cierre de #form-container -->

<?php
    return ob_get_clean();
}

error_log('El shortcode [generador_envios] se está registrando.');
?>
