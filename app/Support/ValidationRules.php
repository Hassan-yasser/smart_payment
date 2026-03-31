<?php

namespace App\Support;

class ValidationRules
{
    
    public static function registration(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['nullable', 'in:admin,user,staff'],
        ];
    }

    
    public static function login(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    
    public static function otpRequest(): array
    {
        return [
            'email' => ['required', 'email'],
            'purpose' => ['required', 'string', 'max:100'],
        ];
    }

    
    public static function profile(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'avatar' => ['sometimes', 'file', 'image', 'max:2048'],
        ];
    }

    
    public static function payment(): array
    {
        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'method' => ['required', 'in:paypal,credit_card,wallet'],
            'amount' => ['required', 'numeric', 'min:1'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'card_number' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    
    public static function refundRequest(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ];
    }

    
    public static function refundDecision(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    
    public static function shipment(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'destination_address' => ['required', 'string', 'max:500'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:1'],
            'status' => ['sometimes', 'in:pending,processing,in_transit,delivered,cancelled'],
        ];
    }
}
