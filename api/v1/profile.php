<?php
require '../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ProfileApiV1 {
    public function get($params) {
        $key = JWT_SECRET;
        $access_token = $_COOKIE['access_token'];

        if(isset($access_token)){
            $payload = JWT::decode($access_token, new Key($key, 'HS256'));
        }
        
        $db = new Database([]);
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$payload->id]);
        return $user;
    }
    
    public function post($data) {
        // POST /api/v1/users
        return ['message' => 'User created', 'data' => $data];
    }
    
    public function put($params, $data) {
        // PUT /api/v1/users/123
        return ['message' => 'User updated', 'id' => $params['id'], 'data' => $data];
    }
    
    public function delete($params) {
        // DELETE /api/v1/users/123
        return ['message' => 'User deleted', 'id' => $params['id']];
    }
}
?>