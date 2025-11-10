<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;

class ClientController extends Controller
{
    /**
     * Listar todos os clientes
     */
    public function index()
    {
        $clients = Client::all();
        return response()->json($clients);
    }

    /**
     * Criar um cliente (ADMIN e MANAGER)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['ADMIN', 'MANAGER'])) {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $data = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:clients',
        ]);

        $client = Client::create($data);

        return response()->json(['message' => 'Cliente criado com sucesso', 'client' => $client], 201);
    }

    /**
     * Exibir um cliente
     */
    public function show($id)
    {
        
        $client = Client::find($id);
        if (!$client) {
            return response()->json(['message' => 'Cliente não encontrado'], 404);
        }

        return response()->json($client);
    }

    /**
     * Atualizar um cliente (ADMIN e MANAGER)
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        if (!in_array($user->role, ['ADMIN', 'MANAGER'])) {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $client = Client::find($id);
        if (!$client) {
            return response()->json(['message' => 'Cliente não encontrado'], 404);
        }

        $data = $request->validate([
            'name'  => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:clients,email,' . $id,
        ]);

        $client->update($data);

        return response()->json(['message' => 'Cliente atualizado com sucesso', 'client' => $client]);
    }

    /**
     * Deletar cliente (ADMIN e MANAGER)
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if (!in_array($user->role, ['ADMIN', 'MANAGER'])) {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $client = Client::find($id);
        if (!$client) {
            return response()->json(['message' => 'Cliente não encontrado'], 404);
        }

        $client->delete();

        return response()->json(['message' => 'Cliente removido com sucesso']);
    }
}
