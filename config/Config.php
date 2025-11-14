<?php
// config/Config.php
// Clase base de configuración global del sistema.
class Config
{
    // Datos de conexión a la base de datos
    protected string $dbHost = '127.0.0.1';
    protected string $dbName = 'chatbot_db';
    protected string $dbUser = 'root';
    protected string $dbPass = '';

    // URL base del proyecto 
    public string $baseUrl = 'http://localhost/chatbot';

    // Parámetros para funcionalidades extra
    public int $spamWindowSeconds = 30;   // ventana de tiempo para antispam
    public int $spamMaxRepeat = 3;        // repeticiones máximas permitidas

    // Devuelve el DSN de conexión PDO
    public function getDsn(): string
    {
        return "mysql:host={$this->dbHost};dbname={$this->dbName};charset=utf8mb4";
    }
}
