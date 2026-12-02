<?php

use Illuminate\Support\Facades\App;

if (! function_exists('tenant_storage_dir')) {
    /**
     * Prefix nama folder upload dengan subfolder tenant (apotek) yang aktif,
     * supaya file setiap apotek tersimpan terpisah di storage/app/public/tenants/{key}/...
     * dan mudah ditelusuri manual per apotek kalau ada kendala.
     */
    function tenant_storage_dir(string $sub): string
    {
        $key = App::bound('tenant') ? App::make('tenant')->key : 'shared';

        return "tenants/{$key}/{$sub}";
    }
}
