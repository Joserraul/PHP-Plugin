jQuery(document).ready(function($) {
    function formatCountry(country) {
        if (!country.id) {
            return country.text;
        }
        var $country = $(
            '<span><img src="' + generadorEnviosAjax.pluginUrl + 'img/' + $(country.element).data('image') + '" class="img-flag" /> ' + country.text + '</span>'
        );
        return $country;
    }

     if ($('#origen_telefono_codigo').length) {
        $('#origen_telefono_codigo').select2({
            minimumResultsForSearch: Infinity,
            templateResult: formatCountry,
            templateSelection: formatCountry,
            width: 'auto',
        });
    }

    if ($('#destinatario_pais').length) {
        $('#destinatario_pais').select2({
            minimumResultsForSearch: Infinity,
            templateResult: formatCountry,
            templateSelection: formatCountry,
            width: '100%'
        });
    }
    
    let lastCalculatedShippingData = null;

    const boxConfigurations = {
        'small': { min_kg: 4, max_kg: 5 },
        'medium': { min_kg: 10, max_kg: 13 },
        'large': { min_kg: 17, max_kg: 20 }
    };

    // Define box configurations in JS as well for the summary display
    const boxConfigurationsDetails = {
        'small': { largo: 16, ancho: 10, alto: 12 },
        'medium': { largo: 20, ancho: 16, alto: 15 },
        'large': { largo: 26, ancho: 16, alto: 15 }
    };

        // Manejo de la visibilidad de las dimensiones personalizadas
    const boxTypeSelect = $('#box_type');
    const customDimensions = $('#custom-dimensions');
    const boxDimensionsInfo = $('#box-dimensions-info');
    const boxDisclaimerInfo = $('#box-disclaimer-info');
    const pesoHelperText = $('#peso-helper-text');
    const unidadPesoSelect = $('#unidad_peso');
    

     function updateBoxAndWeightInfo() {
        const selectedType = boxTypeSelect.val();
        const selectedUnit = unidadPesoSelect.val();

        if (selectedType === 'custom') {
            customDimensions.show();
            boxDimensionsInfo.hide();
            boxDisclaimerInfo.hide();
            if (selectedUnit === 'lb') {
                pesoHelperText.text(`Peso en libras (máx. 66 lb para cajas personalizadas)`);
            } else {
                pesoHelperText.text(`Peso en kilogramos (máx. 30 kg para cajas personalizadas)`);
            }
        } else {
            customDimensions.hide();
            const dims = boxConfigurationsDetails[selectedType];
            const config = boxConfigurations[selectedType];

            if (dims) {
                boxDimensionsInfo.text(`Dimensiones: ${dims.largo}x${dims.ancho}x${dims.alto} in`).show();
                boxDisclaimerInfo.show();
            }

            if (config) {
                 if (selectedUnit === 'lb') {
                    const min_lb = Math.floor(config.min_kg * 2.20462);
                    const max_lb = Math.floor(config.max_kg * 2.20462);
                    pesoHelperText.text(`Peso en libras (mínimo ${min_lb} lb y máximo ${max_lb} lb).`);
                } else {
                    pesoHelperText.text(`Peso en kilogramos (mínimo ${config.min_kg} kg y máximo ${config.max_kg} kg).`);
                }
            }
        }
    }

    boxTypeSelect.on('change', updateBoxAndWeightInfo);
    unidadPesoSelect.on('change', updateBoxAndWeightInfo);

    // Initial check on page load
    updateBoxAndWeightInfo();
    function updateDimensionFields() {
        const selectedType = boxTypeSelect.val();
        if (selectedType === 'custom') {
            customDimensions.show();
            boxDimensionsInfo.hide();
            boxDisclaimerInfo.hide();
        } else {
            customDimensions.hide();
            const dims = boxConfigurationsDetails[selectedType];
            if (dims) {
                boxDimensionsInfo.text(`Dimensiones: ${dims.largo}x${dims.ancho}x${dims.alto} in`).show();
                boxDisclaimerInfo.show();
            }
        }
    }

    boxTypeSelect.on('change', updateDimensionFields);

    // Initial check on page load
    updateDimensionFields();

    $('#generador-envios-form').on('form-validated', function() {
        var formData = $(this).serializeArray();
        var data = {};
        $(formData).each(function(index, obj){
            data[obj.name] = obj.value;
        });

        data.action = 'mi_calculo';
        data.nonce = generadorEnviosAjax.nonce;

        $.ajax({
            url: generadorEnviosAjax.ajaxurl,
            type: 'POST',
            data: data,
            beforeSend: function() {
                $('#calcular-envio').prop('disabled', true).text('Calculando...');
            },
            success: function(response) {
                if (response.success) {
                    lastCalculatedShippingData = response.data;
                    $('#generador-envios-form').hide();

                    if (response.data.destinatario_nombre) {
                        $('#resumen-envio-titulo').text('Resumen del envío de ' + response.data.destinatario_nombre);
                    }

                    // Populate Origin
                    $('#origen-direccion-previo').text(data.origen_direccion);
                    $('#origen-ciudad-previo').text(data.origen_ciudad);
                    $('#origen-estado-previo').text(data.origen_estado);
                    $('#origen-cp-previo').text(data.origen_cp);

                    // Populate Destination
                    $('#destino-pais-previo').text(data.destinatario_pais);
                    $('#destino-direccion-previo').text(data.destinatario_direccion);
                    $('#destino-ciudad-previo').text(data.destinatario_ciudad);
                    $('#destino-estado-previo').text(data.destinatario_estado);
                    $('#destino-cp-previo').text(data.destinatario_cp);

                    // Populate Package Details
                      const pesoMostrado = Math.floor(parseFloat(data.peso));
                    $('#peso-previo').text(pesoMostrado + ' ' + data.unidad_peso);
                    $('#valor-declarado-previo').text(data.valor_declarado);

                    if (data.box_type === 'custom') {
                        $('#largo-previo').text(data.largo);
                        $('#ancho-previo').text(data.ancho);
                        $('#alto-previo').text(data.alto);
                    } else if (boxConfigurationsDetails[data.box_type]) {
                        const dims = boxConfigurationsDetails[data.box_type];
                        $('#largo-previo').text(dims.largo);
                        $('#ancho-previo').text(dims.ancho);
                        $('#alto-previo').text(dims.alto);
                    }

                    // Populate Costs
                    // $('#billable-weight-display').text(response.data.peso_facturable);
                    $('#estimated-cost').text(response.data.costo_estimado);
                    
                    $('#shipping-result').show();
                    
                    console.log('Pedido creado con ID:', response.data.order_id);
                } else {
                    alert('Error: ' + (response.data.message || 'Error en el cálculo'));
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Error AJAX:', textStatus, errorThrown);
                alert('Ocurrió un error de comunicación. Por favor, intente de nuevo.');
            },
            complete: function() {
                $('#calcular-envio').prop('disabled', false).text('Calcular Envío');
            }
        });
    });

    $('#editar-pedido').on('click', function() {
        location.reload();
    });

    $('#generar-etiqueta').on('click', function(e) {
        e.preventDefault();

        if (lastCalculatedShippingData && lastCalculatedShippingData.payment_url) {
            window.location.href = lastCalculatedShippingData.payment_url;
        } else {
            console.error('No se encontró la URL de pago.');
            alert('Hubo un error al procesar el pago. Por favor, intenta de nuevo.');
        }
    });
});