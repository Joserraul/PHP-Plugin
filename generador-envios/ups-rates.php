<?php
/**
 * Funciones para la integración con la API de tarifas de UPS.
 * Proyecto: Frank
 */

if (!defined('ABSPATH')) exit;

function get_ups_shipping_rates($package_details) {
    // 1. Limpieza de token para pruebas con ngrok
    delete_transient('ups_access_token'); 

    // 2. Obtener el token de acceso OAuth2
    $access_token = get_ups_access_token();
    if (!$access_token) {
        return new WP_Error('ups_api_error', 'No se pudo obtener el token de acceso de UPS.');
    }

    // 3. Construcción del Payload (Sintaxis Corregida)
    $payload = [
        "RateRequest" => [
            "Request" => [
                "TransactionReference" => [
                    "CustomerContext" => "FormCourier Rating Request"
                ]
            ],
            "Shipment" => [
                "Shipper" => [
                    "Name" => "Form Courier Sender",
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
                    "Name" => "Econogrupo Miami",
                    "Address" => [
                        "AddressLine" => ["8010 NW 66th St"],
                        "City" => "Miami",
                        "StateProvinceCode" => "FL",
                        "PostalCode" => "33166",
                        "CountryCode" => "US"
                    ]
                ],
                "Service" => [
                    "Code" => "03",
                    "Description" => "UPS Ground"
                ],
                "Package" => [
                    [
                        "PackagingType" => ["Code" => "02"],
                        "Dimensions" => [
                            "UnitOfMeasurement" => ["Code" => "IN"],
                            "Length" => (string)round($package_details['largo']),
                            "Width"  => (string)round($package_details['ancho']),
                            "Height" => (string)round($package_details['alto'])
                        ],
                        "PackageWeight" => [
                            "UnitOfMeasurement" => ["Code" => "LBS"],
                            "Weight" => (string)round($package_details['peso'], 1)
                        ]
                    ]
                ]
            ]
        ]
    ];

    // 4. URL de la API (v1/Rate con R mayúscula)
    $api_url = "https://wwwcie.ups.com/api/rating/v1/Rate";

    $response = wp_remote_post($api_url, [
        'headers' => [
            'Authorization' => 'Bearer ' . $access_token,
            'Content-Type'  => 'application/json',
            'transId'       => uniqid("FC-"),
            'transactionSrc'=> 'FormCourier'
        ],
        'body'    => json_encode($payload),
        'method'  => 'POST',
        'timeout' => 30
    ]);

    if (is_wp_error($response)) {
        return new WP_Error('ups_api_error', $response->get_error_message());
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    error_log("Form Courier - Respuesta UPS: " . $body);

    // 5. Extracción segura del precio y peso facturable
     $rated_shipment = null;
    if (isset($data['RateResponse']['RatedShipment'])) {
        // Si es un array de envíos (índice 0 existe), toma el primero. Si no, usa el objeto directamente.
        if (isset($data['RateResponse']['RatedShipment'][0])) {
            $rated_shipment = $data['RateResponse']['RatedShipment'][0];
        } else {
            $rated_shipment = $data['RateResponse']['RatedShipment'];
        }
    }

    if ($rated_shipment) {
        $price = floatval($rated_shipment['TotalCharges']['MonetaryValue'] ?? 0);
        $billable_weight = floatval($rated_shipment['BillableWeight']['Weight'] ?? 0);

        if ($price > 0) {
            return [
                'price' => $price,
                'billable_weight' => $billable_weight
            ];
        }
    }

    return new WP_Error('ups_api_error', 'UPS no devolvió una tarifa válida.');
}