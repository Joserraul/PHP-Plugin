<?php
/*
 * Plugin Name: Generador de Envíos - Test
 * Description: Un plugin para generar envíos con integración oficial UPS REST v1.
 * Version: 1.3
 * Author: Joserraul
 */

if (!defined('ABSPATH')) exit;

define('GENERADOR_ENVIOS_PATH', plugin_dir_path(__FILE__));
define('GENERADOR_ENVIOS_URL', plugin_dir_url(__FILE__));

require_once GENERADOR_ENVIOS_PATH . 'includes/formulario-code.php';

// 1. CONFIGURACIÓN DE DESTINO Y CREDENCIALES
define('ECONOGRUPO_DESTINO_NOMBRE_COMPLETO', 'NOMBRE');
define('ECONOGRUPO_DESTINO_DIRECCION', 'DIRECCION');
define('ECONOGRUPO_DESTINO_CIUDAD', 'CIUDAD');
define('ECONOGRUPO_DESTINO_ESTADO', 'ESTADO');
define('ECONOGRUPO_DESTINO_CP', 'CP');
define('ECONOGRUPO_DESTINO_PAIS', 'PAIS');
define('ECONOGRUPO_DESTINO_TELEFONO', 'TELEFONO');

define('UPS_CLIENT_ID', 'ID DE CLIENTE');
define('UPS_CLIENT_SECRET', 'SECRET DE CLIENT');
define('UPS_SHIPPER_NUMBER', 'NUMERO DE CLIENT'); // <--- Actualiza este valor
define('UPS_API_URL', 'https://wwwcie.ups.com/api/shipments/v1/ship');
define('UPS_API_URL_RATING', 'https://wwwcie.ups.com/api/rating/v1/Rate');
define('UPS_OAUTH_TOKEN_URL', 'https://wwwcie.ups.com/security/v1/oauth/token');
define('UPS_PASSWORD', 'CONTRASEÑA DE CLIENTE');

/**
 * Obtiene el Token Oauth2 de UPS
 */
function get_ups_access_token() {
    $token_url = UPS_OAUTH_TOKEN_URL;
    $credentials = base64_encode(UPS_CLIENT_ID . ':' . UPS_CLIENT_SECRET);

    $headers = [
        'Content-Type: application/x-www-form-urlencoded',
        'Authorization: Basic ' . $credentials
    ];
    
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $response = curl_exec($ch);
    $data = json_decode($response, true);
    curl_close($ch);

    return $data['access_token'] ?? false;
}

/**
 * Genera la etiqueta de envío siguiendo el estándar de la documentación UPS v1
 */
function get_ups_shipping_label($package_details) {
    $access_token = get_ups_access_token();
    if (!$access_token) return ['error' => 'No se pudo obtener el token.'];

    // ESTRUCTURA CORRECTA PARA UPS REST v1
    $payload = [
        "ShipmentRequest" => [
            "Request" => [
                "RequestOption" => "nonvalidate",
                "TransactionReference" => [
                    "CustomerContext" => "Form Courier Label"
                ]
            ],
            "Shipment" => [
                "Description" => "Envio Form Courier",
                "Shipper" => [
                    "Name" => $package_details['origen_nombre'],
                    "AttentionName" => $package_details['origen_nombre'],
                    "TaxIdentificationNumber" => "123456",
                    "Phone" => ["Number" => "1234567890"],
                    "ShipperNumber" => "Y85G19",
                    "Address" => [
                        "AddressLine" => [$package_details['origen_direccion']],
                        "City" => $package_details['origen_ciudad'],
                        "StateProvinceCode" => $package_details['origen_estado'],
                        "PostalCode" => $package_details['origen_cp'],
                        "CountryCode" => "US"
                    ]
                ],
                "ShipTo" => [
                    "Name" => ECONOGRUPO_DESTINO_NOMBRE_COMPLETO,
                    "AttentionName" => "Gerente de Almacen",
                    "Phone" => ["Number" => "3059045137"],
                    "Address" => [
                        "AddressLine" => [ECONOGRUPO_DESTINO_DIRECCION],
                        "City" => ECONOGRUPO_DESTINO_CIUDAD,
                        "StateProvinceCode" => ECONOGRUPO_DESTINO_ESTADO,
                        "PostalCode" => ECONOGRUPO_DESTINO_CP,
                        "CountryCode" => "US"
                    ]
                ],
                "Service" => ["Code" => "03"], // UPS Ground
                "Package" => [
                    [
                        "Description" => "Paquete de Envio",
                        "Packaging" => ["Code" => "02"],
                        "Dimensions" => [
                            "UnitOfMeasurement" => ["Code" => "IN"],
                            "Length" => (string)$package_details['largo'],
                            "Width" => (string)$package_details['ancho'],
                            "Height" => (string)$package_details['alto']
                        ],
                        "PackageWeight" => [
                            "UnitOfMeasurement" => ["Code" => "LBS"],
                            "Weight" => (string)$package_details['peso']
                        ]
                    ]
                ],
                "PaymentInformation" => [
                    "ShipmentCharge" => [
                        "Type" => "01",
                        "BillShipper" => ["AccountNumber" => "Y85G19"]
                    ]
                ]
            ],
            "LabelSpecification" => [
                "LabelImageFormat" => ["Code" => "PDF"],
                "HTTPUserAgent" => "Mozilla/4.5"
            ]
        ]
    ];

    $api_url = "https://wwwcie.ups.com/api/shipments/v1/ship";

    $response = wp_remote_post($api_url, [
        'method'    => 'POST',
        'headers'   => [
            'Authorization' => 'Bearer ' . $access_token,
            'Content-Type'  => 'application/json',
            'transId'       => uniqid("FC"),
            'transactionSrc'=> 'FormCourier'
        ],
        'body'      => json_encode($payload),
        'timeout'   => 45
    ]);

    if (is_wp_error($response)) return ['error' => $response->get_error_message()];

    return json_decode(wp_remote_retrieve_body($response), true);
}


function carga_pluguin() {
    require_once GENERADOR_ENVIOS_PATH . 'includes/formulario-handler.php';
}
// add_action('init', 'carga_pluguin');

function generador_envios_enqueue_scripts() {
    // Registrar estilos
    wp_register_style(
        'select2-style',
        'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css',
        array(),
        '4.0.13'
    );

    wp_register_style(
        'formulario-style',
        plugins_url('css/formulario-style.css', __FILE__),
        array('select2-style'), // Depende de select2
        time() // Para evitar caché
    );

    // Registrar scripts
    wp_register_script(
        'select2-script',
        'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js',
        array('jquery'),
        '4.0.13',
        true
    );

    wp_register_script(
        'courier-ajax',
        plugins_url('js/courier-ajax.js', __FILE__),
        array('jquery', 'select2-script'), // Depende de jquery y select2
        time(), // Para evitar caché
        true
    );

    // Encolar todo
    wp_enqueue_style('formulario-style');
    wp_enqueue_script('courier-ajax');

    wp_localize_script(
        'courier-ajax',
        'generadorEnviosAjax',
        array(
            'ajaxurl'        => admin_url('admin-ajax.php'),
            'nonce'          => wp_create_nonce('generar_etiqueta_nonce'),
            'destino_nombre' => ECONOGRUPO_DESTINO_NOMBRE_COMPLETO,
            'destino_ciudad' => ECONOGRUPO_DESTINO_CIUDAD,
            'destino_estado' => ECONOGRUPO_DESTINO_ESTADO,
            'destino_cp'     => ECONOGRUPO_DESTINO_CP,
            'destino_pais'   => ECONOGRUPO_DESTINO_PAIS,
            'pluginUrl'      => GENERADOR_ENVIOS_URL
        )
    );
}

add_action('wp_enqueue_scripts', 'generador_envios_enqueue_scripts', 999);

function generador_envios_shortcode($atts) {
        $box_configurations = [
            'small'  => ['min_kg' => 4,  'max_kg' => 5,  'largo' => 16, 'ancho' => 10, 'alto' => 12],
            'medium' => ['min_kg' => 10, 'max_kg' => 13, 'largo' => 20, 'ancho' => 16, 'alto' => 15],
            'large'  => ['min_kg' => 17, 'max_kg' => 20, 'largo' => 26, 'ancho' => 16, 'alto' => 15],
        ];
    $form_html = formulario_code();
    ob_start();
    ?>
 <script>
    document.addEventListener('DOMContentLoaded', function() {
       setTimeout(function() {
            const loader = document.getElementById('loader-container');
            const formWrapper = document.getElementById('form-wrapper');

            if (loader && formWrapper) {
                loader.style.opacity = '0';
                loader.style.visibility = 'hidden';
setTimeout(function() {
                    loader.style.display = 'none';
                }, 500);

                formWrapper.style.display = 'block';
            }
        }, 3000);
        const form = document.getElementById('generador-envios-form');
        if (!form) {
            console.error('Formulario con ID "generador-envios-form" no encontrado.');
            return;
        }

        // Element references
        const valorInput = document.getElementById('valor_declarado');
        const pesoInput = document.getElementById('peso');
        const largoInput = document.getElementById('largo');
        const anchoInput = document.getElementById('ancho');
        const altoInput = document.getElementById('alto');
        const boxTypeSelect = document.getElementById('box_type');
        const customDimensions = document.getElementById('custom-dimensions');
        const unitSelect = document.getElementById('unidad_peso');
        const boxConfigurations = <?php echo json_encode($box_configurations); ?>;

        const boxDimensionsInfo = document.getElementById('box-dimensions-info');
        const pesoHelperText = document.getElementById('peso-helper-text');
        const boxDisclaimerInfo = document.getElementById('box-disclaimer-info');

        const boxConfigurationsDetails = {
            'small': { texto: 'Caja Pequeña (16x10x12 in)' },
            'medium': { texto: 'Caja Mediana (20x16x15 in)' },
            'large': { texto: 'Caja Grande (26x16x15 in)' }
        };

    function updateBoxInfo() {
            const selectedType = boxTypeSelect.value;
            const selectedUnit = unitSelect.value;

            if (boxConfigurations[selectedType] && boxConfigurationsDetails[selectedType]) {
                const config = boxConfigurations[selectedType];
                const details = boxConfigurationsDetails[selectedType];
                boxDimensionsInfo.textContent = `Dimensiones predeterminadas para ${details.texto}.`;
                boxDimensionsInfo.style.display = 'block';

                let minWeight, maxWeight;
                if (selectedUnit === 'lb') {
                    minWeight = Math.floor(config.min_kg * 2.20462);
                    maxWeight = Math.floor(config.max_kg * 2.20462);
                } else {
                    minWeight = config.min_kg;
                    maxWeight = config.max_kg;
                }

                pesoHelperText.textContent = `Peso en ${selectedUnit} (mínimo ${minWeight} ${selectedUnit} y máximo ${maxWeight} ${selectedUnit}).`;
                boxDisclaimerInfo.style.display = 'block';
            } else {
                boxDimensionsInfo.style.display = 'none';
                let maxWeight;
                const maxPesoKgCustom = 30;
                if (selectedUnit === 'lb') {
                    maxWeight = Math.floor(maxPesoKgCustom * 2.20462);
                } else {
                    maxWeight = maxPesoKgCustom;
                }
                pesoHelperText.textContent = `Peso en ${selectedUnit} (máx. ${maxWeight} ${selectedUnit} para cajas personalizadas)`;
                boxDisclaimerInfo.style.display = 'none';
            }
        }


        boxTypeSelect.addEventListener('change', updateBoxInfo);
        updateBoxInfo();
        

        const origenCodigoPostalInput = document.getElementById('origen_cp');
        const destinoCodigoPostalInput = document.getElementById('destinatario_cp');
        const emailInput = document.getElementById('origen_email');

        function clearError(input) {
            const group = input.closest('.form-group');
            if (!group) return;
            input.classList.remove('error');
            const error = group.querySelector('.error-message');
            if (error) {
                error.remove();
            }
        }
        const fieldsToClearErrorOnInput = [
            document.getElementById('origen_nombre_completo'),
            document.getElementById('origen_email'),
            document.getElementById('origen_telefono_numero'),
            document.getElementById('origen_direccion'),
            document.getElementById('origen_ciudad'),
            document.getElementById('origen_estado'),
            document.getElementById('origen_cp'),
            document.getElementById('destinatario_direccion'),
            document.getElementById('destinatario_ciudad'),
            document.getElementById('destinatario_estado'),
            document.getElementById('destinatario_cp'),
            valorInput,
            pesoInput,
            largoInput,
            anchoInput,
            altoInput
        ];

        fieldsToClearErrorOnInput.forEach(input => {
            if (input) {
                const eventType = input.tagName.toLowerCase() === 'select' ? 'change' : 'input';
                input.addEventListener(eventType, () => {
                    if (input.value.trim() !== '') {
                        clearError(input);
                    }
                });
            }
        });

        const phoneLengths = {
            '+1': 10,  // USA
            '+52': 10, // Mexico
            '+57': 10, // Colombia
            '+51': 9,  // Peru
            '+56': 9,  // Chile
            '+54': 10, // Argentina
            '+58': 10, // Venezuela
            '+593': 9  // Ecuador
        };

        const origenTelefonoCodigo = document.getElementById('origen_telefono_codigo');
        const origenTelefonoNumero = document.getElementById('origen_telefono_numero');
        const origenTelefono = document.getElementById('origen_telefono');

        const validatePhoneOnBlur = () => {
            const number = origenTelefonoNumero.value.replace(/\D/g, '');
            if (number.length === 0) {
                // Don't show a length error if the field is empty, the required check will handle it
                return true;
            }
            const code = origenTelefonoCodigo.value;
            const expectedLength = phoneLengths[code];

            clearError(origenTelefonoNumero);
            if (number.length !== expectedLength) {
                showError(origenTelefonoNumero, `El número para ${code} debe tener ${expectedLength} dígitos.`);
                return false;
            }
            return true;
        }

       function actualizarTelefonoCompleto() {
          if (origenTelefonoCodigo && origenTelefonoNumero && origenTelefono) {
            const code = origenTelefonoCodigo.value;
            let number = origenTelefonoNumero.value.replace(/\D/g, '');
            const expectedLength = phoneLengths[code];
            if (number.length > expectedLength) {
                number = number.substring(0, expectedLength);
                origenTelefonoNumero.value = number;
            }

            origenTelefono.value = code + number;
          }
        }

        if (origenTelefonoCodigo && origenTelefonoNumero) {
          setupNumericOnlyValidation(origenTelefonoNumero);
          origenTelefonoCodigo.addEventListener('change', () => {
              actualizarTelefonoCompleto();
              validatePhoneOnBlur();
          });
          origenTelefonoNumero.addEventListener('input', actualizarTelefonoCompleto);
          origenTelefonoNumero.addEventListener('blur', validatePhoneOnBlur);
        }
        actualizarTelefonoCompleto();
        if (!valorInput || !pesoInput || !largoInput || !anchoInput || !altoInput || !boxTypeSelect || !customDimensions) {
            console.error('Faltan uno o más campos de entrada del formulario.');
return;
        }
        boxTypeSelect.addEventListener('change', function() {
            updateBoxInfo();
            const isCustom = this.value === 'custom';
            customDimensions.style.display = isCustom ? 'flex' : 'none';
            largoInput.required = isCustom;
            anchoInput.required = isCustom;
            altoInput.required = isCustom;
            validatePeso(pesoInput);
        });
        unitSelect.addEventListener('change', function() {
            validatePeso(pesoInput);
              updateBoxInfo();
        });

        const maxLargoIn = 60;
        const maxAnchoIn = 60;
        const maxAltoIn = 60;
        const maxPesoKgCustom = 30;
        const minValorUsd = 1;
        const maxValorUsd = 200;

        function showError(input, message) {
            const group = input.closest('.form-group');
            if (!group) return;
            clearError(input);
            input.classList.add('error');
            const errorElement = document.createElement('small');
            errorElement.className = 'error-message';
            errorElement.style.color = 'red';
            errorElement.style.display = 'block';
            errorElement.textContent = message;
            
            const inputContainer = input.closest('.input-group') || input;
            inputContainer.parentNode.insertBefore(errorElement, inputContainer.nextSibling);
        }

        function setupInputValidation(input, validationFn) {
            input.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
                validationFn(this);
            });
        }

        function setupNumericOnlyValidation(input, maxLength) {
            input.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '');
                if (maxLength && value.length > maxLength) {
                    value = value.substring(0, maxLength);
                }
                this.value = value;
            });
        }

        function validateLength(input, expectedLength, fieldName) {
            const value = input.value;
            if (value.length === 0) {
                return true;
            }
            clearError(input);
            if (value.length !== expectedLength) {
                showError(input, `El ${fieldName} debe tener ${expectedLength} dígitos.`);
                return false;
            }
            return true;
        }

         const validatePeso = (input) => {
            clearError(input);
            const value = parseFloat(input.value);
            if (isNaN(value)) return;

            const unit = unitSelect.value;
            const boxType = boxTypeSelect.value;
            const maxPesoKgCustom = 30;

            if (boxType === 'custom') {
                let maxWeight;
                if (unit === 'lb') {
                    maxWeight = Math.floor(maxPesoKgCustom * 2.20462);
                } else {
                    maxWeight = maxPesoKgCustom;
                }

                if (value > maxWeight) {
                    input.value = maxWeight.toFixed(2);
                    showError(input, `El peso para cajas personalizadas no puede exceder los ${maxWeight} ${unit}.`);
                }
            } else if (boxConfigurations[boxType]) {
                const config = boxConfigurations[boxType];
                let minWeight, maxWeight;

                if (unit === 'lb') {
                    minWeight = Math.floor(config.min_kg * 2.20462);
                    maxWeight = Math.floor(config.max_kg * 2.20462);
                } else {
                    minWeight = config.min_kg;
                    maxWeight = config.max_kg;
                }

                if (value < minWeight || value > maxWeight) {
                    showError(input, `El peso para la caja ${boxType} debe estar entre ${minWeight} y ${maxWeight} ${unit}.`);
                }
            }
        };

        const validateDimension = (input, maxDim, dimName) => {
            const value = parseFloat(input.value);
            if (!isNaN(value) && value > maxDim) {
                input.value = maxDim.toFixed(2);
                showError(input, `El ${dimName} no puede exceder las ${maxDim} in.`);
            } else if (input.value === '' || !isNaN(value)) {
                clearError(input);
            }
        };

           const validateValor = (input) => {
            const value = parseFloat(input.value);
            if (input.value !== '' && !isNaN(value)) {
                if (value < minValorUsd) {
                    showError(input, `El valor no puede ser menor que ${minValorUsd}$.`);
                } else if (value > maxValorUsd) {
                    showError(input, `El valor no puede exceder los ${maxValorUsd}$.`);
                } else {
                    clearError(input);
                }
            } else {
                clearError(input);
            }
        };

        setupInputValidation(pesoInput, validatePeso);
        setupInputValidation(largoInput, (input) => validateDimension(input, maxLargoIn, 'largo'));
        setupInputValidation(anchoInput, (input) => validateDimension(input, maxAnchoIn, 'ancho'));
        setupInputValidation(altoInput, (input) => validateDimension(input, maxAltoIn, 'alto'));
        setupInputValidation(valorInput, validateValor);

        if (origenCodigoPostalInput) {
            setupNumericOnlyValidation(origenCodigoPostalInput, 5);
            origenCodigoPostalInput.addEventListener('blur', () => validateLength(origenCodigoPostalInput, 5, 'código postal'));
        }

        if (destinoCodigoPostalInput) {
            setupNumericOnlyValidation(destinoCodigoPostalInput, 5);
            destinoCodigoPostalInput.addEventListener('blur', () => validateLength(destinoCodigoPostalInput, 5, 'código postal'));
        }

        function validateEmail(input) {
            const email = input.value;
            if (email.length === 0) {
                return true;
            }
            clearError(input);
            const emailRegex = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}))$/;
            if (!emailRegex.test(String(email).toLowerCase())) {
                showError(input, 'Por favor, introduce una dirección de correo electrónico válida.');
                return false;
            }
            return true;
        }

        if (emailInput) {
            emailInput.addEventListener('blur', () => validateEmail(emailInput));
        }

        form.addEventListener('submit', function(event) {
            event.preventDefault();
            let hasError = false;
            const requiredFields = [
                document.getElementById('origen_nombre_completo'),
                document.getElementById('origen_email'),
                document.getElementById('origen_telefono_numero'),
                document.getElementById('origen_direccion'),
                document.getElementById('origen_ciudad'),
                document.getElementById('origen_estado'),
                document.getElementById('origen_cp'),
                document.getElementById('destinatario_direccion'),
                document.getElementById('destinatario_ciudad'),
                document.getElementById('destinatario_estado'),
                document.getElementById('destinatario_cp'),
                valorInput,
                pesoInput,
            ];

            if (boxTypeSelect.value === 'custom') {
                requiredFields.push(largoInput, anchoInput, altoInput);
            }

            requiredFields.forEach(input => {
                if (input && !input.value.trim()) {
                    showError(input, 'Este campo es obligatorio.');
                    hasError = true;
                }
            });

            if (!validateEmail(emailInput)) {
                hasError = true;
            }
            if (!validatePhoneOnBlur()) {
                hasError = true;
            }
            if (origenCodigoPostalInput && !validateLength(origenCodigoPostalInput, 5, 'código postal')) {
                hasError = true;
            }
            if (destinoCodigoPostalInput && !validateLength(destinoCodigoPostalInput, 5, 'código postal')) {
                hasError = true;
            }

            if (!hasError) {
                console.log('Validation passed. Triggering AJAX.');
                jQuery(form).trigger('form-validated');
            } else {
                console.log('Validation failed.');
            }
        });
    });
    </script>
    <?php
    $script = ob_get_clean();
    
    return $form_html . $script;
}
add_shortcode('generador_envios', 'generador_envios_shortcode');

add_action('wp_ajax_mi_calculo', 'mi_calculo_ajax_handler');
add_action('wp_ajax_nopriv_mi_calculo', 'mi_calculo_ajax_handler');

function mi_calculo_ajax_handler() {
    try {
        // 1. CONFIGURACIÓN DE CAJAS PREDEFINIDAS
        $box_configurations = [
            'small'  => ['min_kg' => 4,  'max_kg' => 5,  'largo' => 16, 'ancho' => 10, 'alto' => 12],
            'medium' => ['min_kg' => 10, 'max_kg' => 13, 'largo' => 20, 'ancho' => 16, 'alto' => 15],
            'large'  => ['min_kg' => 17, 'max_kg' => 20, 'largo' => 26, 'ancho' => 16, 'alto' => 15],
        ];

        // 2. CAPTURA Y NORMALIZACIÓN DE DATOS
        $box_type        = sanitize_text_field($_POST['box_type'] ?? '');
        $valor_declarado = floatval($_POST['valor_declarado'] ?? 0);
        $peso_input      = floatval($_POST['peso'] ?? 0);
        $unidad_peso     = sanitize_text_field($_POST['unidad_peso'] ?? 'kg');
        
        // Convertimos a KG para la lógica interna de la empresa ($10/kg)
        $peso_input_kg = ($unidad_peso === 'lb') ? $peso_input * 0.453592 : $peso_input;

        if (array_key_exists($box_type, $box_configurations)) {
            $config = $box_configurations[$box_type];
            $largo = $config['largo']; $ancho = $config['ancho']; $alto = $config['alto'];
        } else {
            $largo = floatval($_POST['largo'] ?? 0); 
            $ancho = floatval($_POST['ancho'] ?? 0); 
            $alto  = floatval($_POST['alto'] ?? 0);
        }

        // 3. LLAMADA A LA API DE UPS (Obtenemos la base de transporte real)
        $package_details = [
            'origen_direccion' => sanitize_text_field($_POST['origen_direccion']),
            'origen_ciudad'    => sanitize_text_field($_POST['origen_ciudad']),
            'origen_estado'    => strtoupper(sanitize_text_field($_POST['origen_estado'])),
            'origen_cp'        => sanitize_text_field($_POST['origen_cp']),
            'peso'             => round($peso_input_kg * 2.20462, 1), // UPS requiere Libras
            'largo'            => $largo,
            'ancho'            => $ancho,
            'alto'             => $alto,
            'valor_declarado'  => $valor_declarado
        ];

         $rate_data = get_ups_shipping_rates($package_details);
        if (is_wp_error($rate_data)) {
            throw new Exception($rate_data->get_error_message());
        }

        $ups_base_price = $rate_data['price'];
        $peso_facturable = $rate_data['billable_weight'];

        
        // 4. LÓGICA DE NEGOCIO (API + $10/kg + Seguro + Manejo + Comisión)
        $recargo_por_peso = ceil($peso_input_kg) * 10; // Tu regla de $10 por cada KG
        $recargo_seguro   = $valor_declarado * 0.03;   // Seguro del 3%
        $cargo_fijo       = 3.00;

        // Subtotal antes de la comisión de la pasarela
        $subtotal = $recargo_por_peso + $recargo_seguro + $cargo_fijo;
        
        // Monto final incluyendo la comisión de Stripe/PayPal (3.6% + fijo)
        $costo_final_cliente = $subtotal / 0.964;

        /* AQUI IBA LA LÓGICA ANTIGUA CON LA API.
        // 4. LÓGICA DE NEGOCIO (API + $10/kg + Seguro + Manejo + Comisión)
        $recargo_por_peso = ceil($peso_input_kg) * 10; // Tu regla de $10 por cada KG
        $recargo_seguro   = $valor_declarado * 0.03;   // Seguro del 3%
        $cargo_fijo       = 3.00; 

        // Subtotal antes de la comisión de la pasarela
        $subtotal = $ups_base_price + $recargo_por_peso + $recargo_seguro + $cargo_fijo;
        
        // Monto final incluyendo la comisión de Stripe/PayPal (3.6% + fijo)
        $costo_final_cliente = $subtotal / 0.964; */

        // 5. CREACIÓN DEL PEDIDO EN WOOCOMMERCE
        if (!class_exists('WooCommerce')) throw new Exception('WooCommerce no está activo.');

        $order = wc_create_order();
        
        // Buscamos el producto por SKU (usa el que tengas creado en tu WC)
        $product_id = wc_get_product_id_by_sku('shipping-service-sku') ?: wc_get_product_id_by_sku('ENVIO-ESTIMADO');
        
        if (!$product_id) throw new Exception('No se encontró el producto "Servicio de Envío" en WooCommerce.');

        $order->add_product(wc_get_product($product_id), 1, [
            'subtotal' => $costo_final_cliente,
            'total'    => $costo_final_cliente
        ]);

        // Datos del remitente (Billing)
        $address = [
            'first_name' => sanitize_text_field($_POST['origen_nombre_completo']),
            'email'      => sanitize_email($_POST['origen_email']),
            'phone'      => sanitize_text_field($_POST['origen_telefono']),
            'address_1'  => sanitize_text_field($_POST['origen_direccion']),
            'city'       => sanitize_text_field($_POST['origen_ciudad']),
            'state'      => strtoupper(sanitize_text_field($_POST['origen_estado'])),
            'postcode'   => sanitize_text_field($_POST['origen_cp']),
            'country'    => 'US',
        ];
        $order->set_address($address, 'billing');
           // Datos del destinatario (Shipping)
        $shipping_address = [
            'first_name' => sanitize_text_field($_POST['origen_nombre_completo']), // Asumiendo que el nombre del destinatario es el mismo que el de origen
            'address_1'  => sanitize_text_field($_POST['destinatario_direccion']),
            'city'       => sanitize_text_field($_POST['destinatario_ciudad']),
            'state'      => sanitize_text_field($_POST['destinatario_estado']),
            'postcode'   => sanitize_text_field($_POST['destinatario_cp']),
            'country'    => sanitize_text_field($_POST['destinatario_pais']),
        ];
        $order->set_address($shipping_address, 'shipping');

        // Guardar metadatos esenciales para generar la etiqueta después
        $order->update_meta_data('_peso', round($peso_input_kg * 2.20462, 1));
        $order->update_meta_data('_largo', $largo);
        $order->update_meta_data('_ancho', $ancho);
        $order->update_meta_data('_alto', $alto);
        $order->update_meta_data('_costo_ups_api', $ups_base_price);
        $order->update_meta_data('_valor_declarado', $valor_declarado);

        $order->calculate_totals();
        $order->save();

        // --- INICIO: Generación de Etiqueta Inmediata ---
$order_id = $order->get_id();
$logger = wc_get_logger();
$log_context = array('source' => 'ups-label-generation-immediate');

$logger->info(sprintf('Iniciando generación de etiqueta para pedido %s.', $order_id), $log_context);

if (!$order->get_meta('_ups_tracking_number')) {
    $package_details_label = [
        'origen_nombre'     => $order->get_billing_first_name(),
        'origen_telefono'   => $order->get_billing_phone(),
        'origen_direccion'  => $order->get_billing_address_1(),
        'origen_ciudad'     => $order->get_billing_city(),
        'origen_estado'     => $order->get_billing_state(),
        'origen_cp'         => $order->get_billing_postcode(),
        'peso'              => $order->get_meta('_peso'),
        'largo'             => $order->get_meta('_largo'),
        'ancho'             => $order->get_meta('_ancho'),
        'alto'              => $order->get_meta('_alto'),
    ];

    $logger->info(sprintf('Detalles del paquete para pedido %s: %s', $order_id, print_r($package_details_label, true)), $log_context);

    foreach ($package_details_label as $key => $value) {
        if (empty($value)) {
            $error_message = sprintf('Error para pedido %s: Detalle del paquete "%s" está vacío.', $order_id, $key);
            $logger->error($error_message, $log_context);
            // No detenemos el proceso, pero lo registramos
        }
    }

    $ups_response = get_ups_shipping_label($package_details_label);

    $logger->info(sprintf('Respuesta de UPS para el pedido %s: %s', $order_id, print_r($ups_response, true)), $log_context);

    $shipment_results = $ups_response['ShipmentResponse']['ShipmentResults'] ?? null;
    $package_results = $shipment_results['PackageResults'] ?? null;
    
    if (isset($package_results[0])) {
        $package_results = $package_results[0];
    }

    $tracking_number = $package_results['TrackingNumber'] ?? null;
    $label_image = $package_results['ShippingLabel']['GraphicImage'] ?? null;

    if ($tracking_number && $label_image) {
        $order->update_meta_data('_ups_tracking_number', $tracking_number);
        $order->update_meta_data('_ups_shipping_label_image', $label_image);
        $order->save();

        $note = sprintf('Etiqueta de envío de UPS generada. Tracking: %s', $tracking_number);
        $order->add_order_note($note);
        $logger->info(sprintf('Etiqueta generada para el pedido %s. Tracking: %s', $order_id, $tracking_number), $log_context);
    } else {
        $error_message = 'Error al generar la etiqueta de UPS durante el checkout.';
        $ups_api_error = $ups_response['response']['errors'][0]['message'] ?? null;
        if ($ups_api_error) {
            $error_message .= ' Detalles: ' . $ups_api_error;
        } elseif (isset($ups_response['error'])) {
            $error_message .= ' Detalles: ' . $ups_response['error'];
        } else {
            $error_message .= ' Respuesta inesperada o nula de la API.';
        }
        $order->add_order_note($error_message);
        $logger->error(sprintf('%s para el pedido %s', $error_message, $order_id), $log_context);
    }
}
// --- FIN: Generación de Etiqueta Inmediata ---

        // 6. RESPUESTA AL FRONTEND
       wp_send_json_success([
            'payment_url'    => $order->get_checkout_payment_url(),
            'costo_estimado' => number_format($costo_final_cliente, 2, '.', ''),
            'peso_facturable' => $peso_facturable,
            'base_ups'       => number_format($ups_base_price, 2, '.', ''),
            'recargo_peso'   => number_format($recargo_por_peso, 2, '.', ''),
            'seguro'         => number_format($recargo_seguro, 2, '.', ''),
            'manejo'         => number_format($cargo_fijo, 2, '.', ''),
            'order_id'       => $order->get_id(),
            'destinatario_nombre' => sanitize_text_field($_POST['origen_nombre_completo'] ?? '')
        ]);

    } catch (Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()]);
    }
}
// Registramos el handler
add_action('wp_ajax_mi_calculo', 'mi_calculo_ajax_handler');
add_action('wp_ajax_nopriv_mi_calculo', 'mi_calculo_ajax_handler');


// Incluir el archivo de funciones de tarifas de UPS
require_once plugin_dir_path(__FILE__) . 'ups-rates.php';

// aqui iba generar_etiqueta_ajax_handler

/**
 * Genera el PDF de la etiqueta de envío solo con la informacion del cliente, pero no se esta usando en esta fase.
 */
function ge_generate_shipping_label_pdf($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) return false;

    $tracking_id = $order->get_meta('_shipping_tracking_id') ?: 'TRK' . $order_id;

    $html = '
    <html>
    <head>
        <style>
            @page { size: 4in 6in; margin: 0; }
            body { font-family: Arial, sans-serif; padding: 15px; font-size: 12px; }
            .tracking { font-size: 1.4em; font-weight: bold; text-align: center; margin: 10px 0; padding: 5px; border: 2px solid #000;}
        </style>
    </head>
    <body>
        <div style="text-align:center;"><h4>DOCUMENTO DE ENVÍO</h4></div>
        <p><strong>DE:</strong> ' . esc_html($order->get_billing_first_name()) . '</p>
        <p><strong>ENVIAR A:</strong> ' . esc_html(ECONOGRUPO_DESTINO_NOMBRE_COMPLETO) . '</p>
        <p class="tracking">UPS TRACKING #: ' . esc_html($tracking_id) . '</p>
    </body>
    </html>';

    require_once GENERADOR_ENVIOS_PATH . 'vendor/autoload.php';
    $options = new Dompdf\Options();
    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('4x6', 'portrait');
    $dompdf->render();

    return $dompdf->output();
}

/**
 * Manejador para la descarga del PDF
 */
function ge_handle_label_download() {
    error_log('Download handler started. GET data: ' . print_r($_GET, true));
    if (!isset($_GET['order_id']) || !isset($_GET['nonce'])) {
        status_header(400);
        wp_die('Error: Faltan parámetros en la solicitud.');
    }

    $order_id = intval($_GET['order_id']);
    $nonce = $_GET['nonce'];

    if (!wp_verify_nonce($nonce, 'download_label_nonce_' . $order_id)) {
        status_header(403);
        wp_die('La verificación de seguridad ha fallado. Por favor, recargue la página e intente de nuevo.');
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        status_header(404);
        wp_die('Pedido no encontrado.');
    }

     $label_image_base64 = $order->get_meta('_ups_shipping_label_image');

    if ($label_image_base64) {
        $label_image_data = base64_decode($label_image_base64);
        $tracking_number = $order->get_meta('_ups_tracking_number') ?: $order_id;
        
        $filename = 'UPS-Label-' . $tracking_number . '.pdf';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($label_image_data));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $label_image_data;
        exit;
    } else {
        $pdf_output = ge_generate_shipping_label_pdf($order_id);

        if ($pdf_output) {
            $tracking_id = $order->get_meta('_shipping_tracking_id') ?: 'Envio-' . $order_id;
            $pdf_filename = 'Envio-' . $tracking_id . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $pdf_filename . '"');
            header('Content-Length: ' . strlen($pdf_output));
            
            echo $pdf_output;
            exit;
        } else {
            wp_die('No se pudo generar ni encontrar la etiqueta de envío.');
        }
    }
}
add_action('wp_ajax_download_shipping_label', 'ge_handle_label_download');
add_action('wp_ajax_nopriv_download_shipping_label', 'ge_handle_label_download');

function ge_display_download_button($order_or_id) {
    $order = wc_get_order($order_or_id);

    if (!$order) {
        return;
    }

    $order_id = $order->get_id();

    if ($order->get_meta('_ups_tracking_number')) {
        $nonce = wp_create_nonce('download_label_nonce_' . $order_id);
        $download_url = add_query_arg([
            'action'   => 'download_shipping_label',
            'order_id' => $order_id,
            'nonce'    => $nonce,
        ], admin_url('admin-ajax.php'));

        echo '<div style="margin-top: 20px; padding: 10px; border: 1px solid #ccc;">';
        echo '<h3>Etiqueta de Envío UPS</h3>';
        echo '<p>Tu etiqueta de envío ha sido generada.</p>';
        echo '<a href="' . esc_url($download_url) . '" class="button">Descargar Etiqueta</a>';
        echo '</div>';
    }
}
add_action('woocommerce_thankyou', 'ge_display_download_button', 10, 1);
add_action('woocommerce_admin_order_data_after_shipping_address', 'ge_display_download_button', 10, 1);


require_once plugin_dir_path(__FILE__) . 'ups-rates.php';