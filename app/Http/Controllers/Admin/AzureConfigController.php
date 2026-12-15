<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AzureConfig;
use Illuminate\Http\Request;

/** Config compartida de Azure OpenAI + Azure Speech, editable solo por el admin. */
class AzureConfigController extends Controller
{
    public function edit()
    {
        return view('admin.azure-config', ['config' => AzureConfig::current()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'openai_endpoint' => ['nullable', 'string', 'max:500'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'openai_deployment' => ['nullable', 'string', 'max:255'],
            'speech_region' => ['nullable', 'string', 'max:100'],
            'speech_api_key' => ['nullable', 'string', 'max:500'],
        ]);

        AzureConfig::current()->update(array_map(fn (?string $v) => $v !== null ? trim($v) : null, $data));

        return back()->with('status', 'Configuración de Azure guardada.');
    }
}
