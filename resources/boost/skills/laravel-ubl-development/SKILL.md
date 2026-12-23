---
name: laravel-ubl-development
description: >
  Write Peppol BIS Billing 3.0 (UBL) XML for invoices and credit notes in Laravel
  applications with knppy/laravel-ubl.
license: MIT
metadata:
  author: Michael Beers
---

# Laravel UBL

Use this skill when a Laravel application has to produce a UBL or Peppol e-invoice or credit note.

## Primary Goal

- build a `Knppy\Ubl\Invoice` or `Knppy\Ubl\CreditNote` from the application's data and write it with `LaravelUbl::toXml()`

## Workflow

### 1. Inspect the Laravel app context

- find the invoice, line, customer and company models
- check whether `UBL_SUPPLIER_*` and `UBL_PAYMENT_*` are set, or `config/ubl.php` is published

### 2. Apply the package's public API

- `LaravelUbl::supplier()` returns the application's own company from `config/ubl.php`
- `LaravelUbl::paymentMeans($paymentId)` returns payment into the configured bank account
- `LaravelUbl::toXml($document)` returns the XML as a string; store or send it with Laravel's own tools
- `Knppy\Ubl\Calculation\LineCalculator` and `TotalsCalculator` compute line amounts, VAT and totals

### 3. Keep the mapping in one place

- put the translation from models to the data objects in one class, and test its XML output

## Rules, References, and Templates

- pass numbers to `Amount` and `Quantity` as strings or integers, never floats
- use named arguments for the data objects, their parameter order does not follow the document
- use `TotalsCalculator` for totals instead of summing the application's own rounded amounts per line
- the package does not validate the Peppol business rules; validate the XML with the official Schematron or the access point
- see the package README for a complete example

## Examples

- an invoice download route: map the model, call `LaravelUbl::toXml()`, return it with `response()->streamDownload()`

## Anti-patterns

- do not edit the XML string afterwards, set the value on the data objects instead
- do not expect the package to send documents over the Peppol network or to read incoming XML
