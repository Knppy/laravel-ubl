<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Supplier
    |--------------------------------------------------------------------------
    |
    | Your own company, returned by LaravelUbl::supplier(). The registration
    | name, endpoint ID, endpoint scheme and country are required. Empty
    | values are left out of the document.
    |
    | The endpoint is your address on the Peppol network. Its scheme is a code
    | of the EAS list, such as 0106 for a Dutch Chamber of Commerce number.
    | The company ID scheme is a code of the ICD list.
    |
    */

    'supplier' => [
        'registration_name' => env('UBL_SUPPLIER_NAME'),
        'trading_name' => env('UBL_SUPPLIER_TRADING_NAME'),
        'company_id' => env('UBL_SUPPLIER_COMPANY_ID'),
        'company_id_scheme' => env('UBL_SUPPLIER_COMPANY_ID_SCHEME'),
        'vat_number' => env('UBL_SUPPLIER_VAT_NUMBER'),
        'endpoint_id' => env('UBL_SUPPLIER_ENDPOINT_ID'),
        'endpoint_scheme' => env('UBL_SUPPLIER_ENDPOINT_SCHEME'),

        'address' => [
            'street' => env('UBL_SUPPLIER_STREET'),
            'additional_street' => env('UBL_SUPPLIER_ADDITIONAL_STREET'),
            'city' => env('UBL_SUPPLIER_CITY'),
            'postal_zone' => env('UBL_SUPPLIER_POSTAL_ZONE'),
            'country' => env('UBL_SUPPLIER_COUNTRY'),
        ],

        'contact' => [
            'name' => env('UBL_SUPPLIER_CONTACT_NAME'),
            'telephone' => env('UBL_SUPPLIER_CONTACT_TELEPHONE'),
            'email' => env('UBL_SUPPLIER_CONTACT_EMAIL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    |
    | Your own bank account, returned by LaravelUbl::paymentMeans(). The means
    | is a code of the UNCL4461 list: 30 is a credit transfer, 58 a SEPA
    | credit transfer. The IBAN is required.
    |
    */

    'payment' => [
        'means' => env('UBL_PAYMENT_MEANS', '58'),
        'iban' => env('UBL_PAYMENT_IBAN'),
        'bic' => env('UBL_PAYMENT_BIC'),
        'account_name' => env('UBL_PAYMENT_ACCOUNT_NAME'),
    ],

];
