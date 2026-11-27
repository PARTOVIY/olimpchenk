<?php
class UsersApiV1 {
    public function get($params) {
        // GET /api/v1/users или /api/v1/users/123
        if (isset($params['id'])) {
            return $this->getUser($params['id']);
        }
        return $this->getUsers();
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
    
    private function getUsers() {
        return ['users' => [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane']
        ]];
    }
    
    private function getUser($id) {
        return ['user' => ['id' => $id, 'name' => 'John Doe']];
    }
}
?>