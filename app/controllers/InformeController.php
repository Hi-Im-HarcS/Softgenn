<?php
/**
 * Guarda este archivo como: app/controllers/InformeController.php
 * Este controlador se encarga de mostrar el formulario, procesar los datos
 * y generar el PDF final del informe de servicio.
 */

namespace App\Controllers;
//Cargar los modelos necesarios

require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Ubicacion.php';
require_once __DIR__ . '/../models/Servicio.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/inspeccion_general.php';
require_once __DIR__ . '/../models/Informe.php';
require_once __DIR__ . '/../models/Tecnico.php';
require_once __DIR__.  '/../models/EmpresaModel.php';
require_once __DIR__ . '/../models/ServicioModel.php';



// Carga el autoloader de Composer. Es la forma moderna de incluir librerías.
require_once __DIR__ . '/../../vendor/autoload.php';

// Importa (usa) las clases que vamos a necesitar.
use App\Models\Cliente;
use App\Models\Ubicacion;
use App\Models\ServicioModel;
use App\Models\EmpresaModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;

class InformeController {
    
    // Propiedades para almacenar las instancias de los modelos.
    private $servicioModel;
    private $clienteModel;
    private $ubicacionModel;
    private $empresaModel;
    private $db;

    /**
     * El constructor se ejecuta al crear el controlador.
     * Inicializa todos los modelos que vamos a usar.
     */
    public function __construct(PDO $db) {
        $this->db = $db;
        $this->servicioModel = new ServicioModel($db);
        $this->clienteModel = new Cliente($db);
        $this->ubicacionModel = new Ubicacion($db);
        $this->empresaModel = new EmpresaModel($db);
    } // Fin del constructor

    /**
     * Muestra el formulario para crear un nuevo informe.
     */
    public function mostrarFormulario() {
        // Inicia la sesión si no está activa para poder verificar el login.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['id_usuario'])) {
            header('Location: /softGenn/public/index.php?action=login');
            exit();
        }

        // Obtenemos todos los datos para los menús <select> del formulario.
        $clientes = $this->clienteModel->getClientes();
        $departamentos = $this->ubicacionModel->getDepartamentos();
        $tipo_servicio = $this->servicioModel->mostrarTipoServicio();
        $tipo_informe = $this->servicioModel->mostrarTipoInforme();
        $empresas = $this->empresaModel->obtenerEmpresa();

        // Cargamos la vista del formulario y le pasamos todas las variables.
        require_once __DIR__ . '/../views/informes/crear_informe.php';
    } // Fin de mostrarFormulario

    /**
     * Procesa el envío del formulario, guarda los datos y genera el PDF.
     */
    public function procesar_reporte() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Acceso no permitido.");
        }

        $datosFormulario = $_POST;
        $rutasFotos = []; // Array para guardar las rutas de las fotos subidas.

        // Aquí iría tu lógica para procesar firmas y fotos si las tienes.
        
        // Llamamos al método del modelo que guarda todo en la base de datos.
        $nuevoInformeId = $this->servicioModel->guardarInformeCompleto($datosFormulario, $rutasFotos);

        if ($nuevoInformeId) {
            // ¡Éxito! Si se guardó, generamos el PDF inmediatamente.
            $this->generar_pdf($nuevoInformeId);
        } else {
            // Error. Redirigimos de vuelta al formulario con un mensaje de error.
            header('Location: /softGenn/public/index.php?action=crear_informe&error=' . urlencode('Hubo un error al guardar el informe.'));
            exit();
        }
    } // Fin de procesar_reporte

    /**
     * Genera el PDF usando Dompdf.
     */
    public function generar_pdf($id_informe = null) {
        // Habilitamos la visualización de errores para depuración.
        ini_set('display_errors', 1);
        error_reporting(E_ALL);

        if ($id_informe === null) {
            $id_informe = $_GET['id'] ?? null;
        }

        if (!$id_informe) {
            die("Error: No se ha especificado un ID de informe.");
        }

        try {
            // 1. Obtenemos todos los datos del informe usando tu modelo.
            $datos = $this->servicioModel->obtenerInformeCompletoPorId($id_informe);

            if (!$datos) {
                die("Error: No se encontraron los datos para el informe con ID " . htmlspecialchars($id_informe) . ". Verifica que el ID es correcto.");
            }

            // 2. Preparamos las variables para que la vista las pueda usar fácilmente.
            $servicio = $datos['informe'] ?? [];
            $cliente = $datos['cliente'] ?? [];
            // ...y así con todos los demás datos que necesites...

            // 3. Renderizamos la vista HTML y la guardamos en una variable.
            $vistaPath = __DIR__ . '/../views/informes/reporte_pdf.php';
            if (!file_exists($vistaPath)) {
                die("Error Crítico: No se encuentra el archivo de la plantilla del PDF en la ruta: " . $vistaPath);
            }

            ob_start();
            require_once $vistaPath;
            $html = ob_get_clean();

            // 4. Configuramos Dompdf y generamos el PDF.
            $options = new Options();
            $options->set('isRemoteEnabled', true);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream("informe_servicio_" . $id_informe . ".pdf", ["Attachment" => false]);
            exit();

        } catch (\Throwable $e) {
            // Si ocurre cualquier error, lo capturamos y mostramos los detalles.
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            echo "<h1>Error al generar el PDF</h1>";
            echo "<p>Se ha producido un error crítico que ha impedido la creación del documento.</p>";
            echo "<pre>";
            echo "<strong>Mensaje:</strong> " . $e->getMessage() . "\n\n";
            echo "<strong>Archivo:</strong> " . $e->getFile() . "\n";
            echo "<strong>Línea:</strong> " . $e->getLine() . "\n\n";
            echo "<strong>Stack Trace:</strong>\n" . $e->getTraceAsString();
            echo "</pre>";
            exit();
        }
    } // Fin de generar_pdf

} // <-- ESTA ES LA LLAVE FINAL DE LA CLASE InformeController
