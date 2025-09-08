<?php
// app/controllers/empresacontroller.php
namespace App\Controllers;

// CORREGIDO: Se llama al archivo correcto "Empresa.php"
require_once __DIR__ . '/../models/EmpresaModel.php'; 

// CORREGIDO: Se importa la clase correcta con el namespace en minúsculas
use App\Models\EmpresaModel;
use PDO;

class EmpresaController {
    private $empresaModel;

    public function __construct(PDO $db) {
        // CORREGIDO: Se instancia la clase correcta "Empresa"
        $this->empresaModel = new EmpresaModel($db);
    }


    public function listar() {
        try {
            // 1. Obtener todas las empresas llamando al método del modelo.
            $empresas = $this->empresaModel->obtenerEmpresa();

            // 2. Cargar la vista.
            // La vista se encargará de renderizar los datos en HTML.
            // La variable $empresas estará disponible dentro del archivo de la vista.
            // En un framework real, esto se manejaría con un motor de plantillas (ej. Twig).
            // Para este ejemplo, simplemente incluimos el archivo PHP.
            require_once __DIR__ . '/../Views/empresas/lista.php';

        } catch (\Exception $e) {
            // Manejo básico de errores
            error_log($e->getMessage());
            echo "<h1>Error al cargar los datos de las empresas.</h1>";
        }
    }

    /**
     * Muestra la lista de empresas con paginación y búsqueda.
     */
    public function gestionarEmpresas() {
        $this->verificarAdmin();

        $pagina = $_GET['pagina'] ?? 1;
        $busqueda = $_GET['busqueda'] ?? '';
        $porPagina = 15;

        $empresas = $this->empresaModel->obtenerTodasPaginado($pagina, $porPagina, $busqueda);
        $totalEmpresas = $this->empresaModel->contarTodas($busqueda);
        $totalPaginas = ceil($totalEmpresas / $porPagina);

        require_once '../app/views/empresa/gestion_empresa.php';
    }

    /**
     * Muestra el formulario para crear una nueva empresa.
     */
    public function mostrarFormularioCrear() {
        $this->verificarAdmin();
        require_once '../app/views/empresa/crear_empresa.php';
    }

    /**
     * Procesa los datos del formulario de creación.
     */
    public function crearEmpresa() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $exito = $this->empresaModel->crear($_POST);

            if ($exito) {
                header('Location: /softGenn/public/index.php?action=gestionar_empresas&status=creado');
            } else {
                header('Location: /softGenn/public/index.php?action=mostrar_crear_empresa&error=1');
            }
            exit();
        }
    }

    /**
     * Muestra el formulario para editar una empresa existente.
     */
    public function mostrarFormularioEditar() {
        $this->verificarAdmin();
        $id = $_GET['id'] ?? null;
        if (!$id) { die('ID de empresa no especificado.'); }

        $empresa = $this->empresaModel->obtenerPorId($id);
        if (!$empresa) { die('Empresa no encontrada.'); }
        
        require_once '../app/views/empresa/editar_empresa.php';
    }

    /**
     * Procesa los datos del formulario de edición.
     */
    public function editarEmpresa() {
        $this->verificarAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id_empresa'];
            $exito = $this->empresaModel->actualizar($id, $_POST);

            if ($exito) {
                header('Location: /softGenn/public/index.php?action=gestionar_empresas&status=editado');
            } else {
                header('Location: /softGenn/public/index.php?action=mostrar_editar_empresa&id=' . $id . '&error=1');
            }
            exit();
        }
    }

    /**
     * Procesa la eliminación de una empresa.
     */
    public function eliminarEmpresa() {
        $this->verificarAdmin();
        $id = $_GET['id'] ?? null;
        if ($id) {
            $exito = $this->empresaModel->eliminar($id);
            if ($exito) {
                header('Location: /softGenn/public/index.php?action=gestionar_empresas&status=eliminado');
            } else {
                header('Location: /softGenn/public/index.php?action=gestionar_empresas&error=eliminar_fallido');
            }
        } else {
            header('Location: /softGenn/public/index.php?action=gestionar_empresas');
        }
        exit();
    }
    
    private function verificarAdmin() {
        if (!isset($_SESSION['id_rol']) || $_SESSION['id_rol'] != 1) {
            header('Location: /softGenn/public/index.php?action=login&error=' . urlencode('Acceso no autorizado.'));
            exit();
        }
    }
}