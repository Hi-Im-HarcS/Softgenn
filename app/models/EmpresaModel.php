<?php
// app/models/EmpresaModel.php
namespace App\Models;

use PDO;

class EmpresaModel {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * @return array
     */
    
   public function obtenerEmpresa() {
        $query = "SELECT e.id_empresa, e.emp_razon_social AS razon_social
            FROM empresa e
            ORDER BY e.emp_razon_social ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerTodasPaginado($pagina = 1, $porPagina = 15, $busqueda = '') {
        $offset = ($pagina - 1) * $porPagina;
        $sql = "SELECT * FROM empresa";

        // ===== INICIO DE LA CORRECCIÓN CLAVE =====
        if (!empty($busqueda)) {
            // Se usan dos placeholders con nombres diferentes
            $sql .= " WHERE emp_razon_social LIKE :busqueda_rs OR emp_nit LIKE :busqueda_nit";
        }
        // ===== FIN DE LA CORRECCIÓN CLAVE =====

        $sql .= " ORDER BY emp_razon_social ASC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        
        $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        if (!empty($busqueda)) {
            $searchTerm = '%' . $busqueda . '%';
            // Se asigna el valor de búsqueda a cada uno de los placeholders
            $stmt->bindValue(':busqueda_rs', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':busqueda_nit', $searchTerm, PDO::PARAM_STR);
        }
        
        // Esta es la línea 39 que ahora funcionará correctamente
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarTodas($busqueda = '') {
        $sql = "SELECT COUNT(*) FROM empresa";
        if (!empty($busqueda)) {
            // Aplicamos la misma corrección aquí por consistencia
            $sql .= " WHERE emp_razon_social LIKE :busqueda_rs OR emp_nit LIKE :busqueda_nit";
        }
        
        $stmt = $this->db->prepare($sql);
        
        if (!empty($busqueda)) {
            $searchTerm = '%' . $busqueda . '%';
            $stmt->bindValue(':busqueda_rs', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':busqueda_nit', $searchTerm, PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchColumn();
    }

    // --- El resto de tus funciones (crear, obtenerPorId, etc.) están bien y no necesitan cambios ---
    public function crear($datos) {
        $sql = "INSERT INTO empresa (emp_razon_social, emp_nit, emp_correo, emp_telefono) VALUES (:emp_razon_social, :emp_nit, :emp_correo, :emp_telefono)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':emp_razon_social' => $datos['emp_razon_social'],
            ':emp_nit'          => $datos['emp_nit'],
            ':emp_correo'       => $datos['emp_correo'],
            ':emp_telefono'     => $datos['emp_telefono']
        ]);
    }
    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT * FROM empresa WHERE id_empresa = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function actualizar($id, $datos) {
        $sql = "UPDATE empresa SET emp_razon_social = :emp_razon_social, emp_nit = :emp_nit, emp_correo = :emp_correo, emp_telefono = :emp_telefono WHERE id_empresa = :id_empresa";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id_empresa'       => $id,
            ':emp_razon_social' => $datos['emp_razon_social'],
            ':emp_nit'          => $datos['emp_nit'],
            ':emp_correo'       => $datos['emp_correo'],
            ':emp_telefono'     => $datos['emp_telefono']
        ]);
    }
    public function eliminar($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM empresa WHERE id_empresa = :id");
            return $stmt->execute([':id' => $id]);
        } catch (\PDOException $e) {
            return false;
        }
    }
}