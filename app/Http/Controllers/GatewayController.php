<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gateway;

class GatewayController extends Controller
{
    public function index()
    {
        return response()->json(Gateway::all());
    }

    public function show($id)
    {
        $gateway = Gateway::find($id);

        if (!$gateway) {
            return response()->json(['message' => 'Gateway não encontrado'], 404);
        }

        return response()->json($gateway);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'token' => 'nullable|string',
            'is_active' => 'boolean',
            'priority' => 'integer|min:1',
        ]);

        $gateway = Gateway::create($validated);

        return response()->json($gateway, 201);
    }

    public function update(Request $request, $id)
    {
        $gateway = Gateway::find($id);

        if (!$gateway) {
            return response()->json(['message' => 'Gateway não encontrado'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'token' => 'nullable|string',
            'is_active' => 'boolean',
            'priority' => 'integer|min:1',
        ]);

        $gateway->update($validated);

        return response()->json($gateway);
    }

    public function destroy($id)
    {
        $gateway = Gateway::find($id);

        if (!$gateway) {
            return response()->json(['message' => 'Gateway não encontrado'], 404);
        }

        $gateway->delete();

        return response()->json(['message' => 'Gateway removido com sucesso']);
    }

    // 🔄 Ativar / desativar
    public function toggle($id)
    {
        $gateway = Gateway::find($id);

        if (!$gateway) {
            return response()->json(['message' => 'Gateway não encontrado'], 404);
        }

        $gateway->is_active = !$gateway->is_active;
        $gateway->save();

        return response()->json([
            'message' => 'Status atualizado com sucesso',
            'is_active' => $gateway->is_active,
        ]);
    }

    // 🔢 Alterar prioridade
    public function priority(Request $request, $id)
    {
        $gateway = Gateway::find($id);

        if (!$gateway) {
            return response()->json(['message' => 'Gateway não encontrado'], 404);
        }

        $validated = $request->validate([
            'priority' => 'required|integer|min:1',
        ]);

        $gateway->priority = $validated['priority'];
        $gateway->save();

        return response()->json([
            'message' => 'Prioridade atualizada com sucesso',
            'priority' => $gateway->priority,
        ]);
    }
}
