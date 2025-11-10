<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Listar todos os usuários (somente admin ou manager)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['ADMIN', 'MANAGER'])) {
            return response()->json(['message' => 'Acesso negado'], 403);
        } 

        $users = User::select('id', 'email', 'role')->get();
        return response()->json($users);
    }

    /**
     * Criar novo usuário (apenas ADMIN)
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== 'ADMIN') {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $data = $request->validate([
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role'     => 'required|in:ADMIN,MANAGER,FINANCE,USER'
        ]);

        $user = User::create([
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => $data['role']
        ]);

        return response()->json(['message' => 'Usuário criado com sucesso', 'user' => $user], 201);
    }

    /**
     * Mostrar um usuário específico
     */
    public function show($id)
    {
        $user = User::select('id', 'email', 'role')->find($id);
        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado'], 404);
        }

        return response()->json($user);
    }

    /**
     * Atualizar usuário (somente ADMIN)
     */
    public function update(Request $request, $id)
    {
        if ($request->user()->role !== 'ADMIN') {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado'], 404);
        }

        $data = $request->validate([
            'email'    => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'sometimes|min:6',
            'role'     => 'sometimes|in:ADMIN,MANAGER,FINANCE,USER'
        ]);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return response()->json(['message' => 'Usuário atualizado com sucesso', 'user' => $user]);
    }

    /**
     * Deletar usuário (somente ADMIN)
     */
    public function destroy(Request $request, $id)
    {
        if ($request->user()->role !== 'ADMIN') {
            return response()->json(['message' => 'Acesso negado'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado'], 404);
        }

        $user->delete();

        return response()->json(['message' => 'Usuário removido com sucesso']);
    }
}
