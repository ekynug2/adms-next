<?php
namespace App\Http\Controllers;


use App\Models\User;

class AuthController {
    
    public function register($data) {
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        
        if (!$name || !$email || !$password) {
            http_response_code(400);
            return json_encode(['error' => 'Missing fields']);
        }
        
        // Check exist
        $user = User::query()->where('email', $email)->first();
        if ($user) {
             http_response_code(409);
             return json_encode(['error' => 'User already exists']);
        }

        // Create
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return json_encode(['message' => 'User registered successfully', 'user' => $user]);
    }
    
    public function login($data) {
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        
        $user = User::query()->where('email', $email)->first();
        
        if (!$user || !password_verify($password, $user->password)) {
            http_response_code(401);
            return json_encode(['error' => 'Invalid credentials']);
        }
        
        // Simple Token (In real app use JWT)
        // For simplicity, we just return user info.
        return json_encode(['message' => 'Login successful', 'user' => $user, 'token' => 'dummy-token-' . $user->id]);
    }
}
