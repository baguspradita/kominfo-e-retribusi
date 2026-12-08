<?php
require_once dirname(__FILE__) . '/ApiResponse.php';

class ApiValidator
{
    public static function validateRequired($body, $required)
    {
        foreach ($required as $field) {
            if (!array_key_exists($field, $body) || trim((string)$body[$field]) === '') {
                return ApiResponse::error('Field wajib belum lengkap: ' . $field, 'VALIDATION_ERROR', 422);
            }
        }
        return null;
    }
}