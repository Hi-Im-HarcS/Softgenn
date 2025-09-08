<?php
// ===== app/controllers/ServicioController.php (VERSIÓN FINAL) =====

namespace App\Controllers;

use App\Models\ServicioModel;
use App\Models\Cliente;
use App\Models\Ubicacion;
use App\Models\EmpresaModel;
use Mpdf\Mpdf;
use PDO;


require_once __DIR__ . '/../models/ServicioModel.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Ubicacion.php';
require_once __DIR__ . '/../models/EmpresaModel.php';

class ServicioController {
    
    private $servicioModel;
    private $clienteModel;
    private $ubicacionModel;
    private $empresaModel;

    public function __construct(PDO $db) {
        $this->servicioModel = new ServicioModel($db);
        $this->clienteModel = new Cliente($db);
        $this->ubicacionModel = new Ubicacion($db);
        $this->empresaModel = new EmpresaModel($db);
    }

    public function mostrarFormularioCrear() {
        if (!isset($_SESSION['id_usuario'])) {
            header('Location: /softGenn/public/index.php?action=login');
            exit();
        }

        $clientes = $this->clienteModel->getClientes();
        $departamentos = $this->ubicacionModel->getDepartamentos();
        $tipos_servicio = $this->servicioModel->mostrarTipoServicio();
        $tipos_informe = $this->servicioModel->mostrarTipoInforme();
       

        require_once '../app/views/informes/crear_informe.php';
    }

    public function guardarInforme() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $directorioFirmas = __DIR__ . '/../../public/uploads/firmas/';
            $directorioFotos = __DIR__ . '/../../public/uploads/fotos/';

            $firmaTecnico = $this->guardarFirma($_POST['firma_tecnico_data'] ?? null, 'tecnico_', $directorioFirmas);
            $firmaCliente = $this->guardarFirma($_POST['firma_cliente_data'] ?? null, 'cliente_', $directorioFirmas);
            
            if (!$firmaTecnico || !$firmaCliente) {
                header('Location: /softGenn/public/index.php?action=crear_informe&error=firma');
                exit();
            }

            $datos = $_POST;
            $datos['ser_firma_tecnico'] = $firmaTecnico;
            $datos['ser_firma_cliente'] = $firmaCliente;

            $rutasFotos = $this->guardarFotos($_FILES['fotos'] ?? [], $_POST['descripciones_fotos'] ?? [], $directorioFotos);

            $idServicio = $this->servicioModel->guardarInformeCompleto($datos, $rutasFotos);

            if ($idServicio) {
                header('Location: /softGenn/public/index.php?action=gestionar_informes&status=creado');
                exit();
            } else {
                header('Location: /softGenn/public/index.php?action=crear_informe&error=db');
                exit();
            }
        }
    }
    
    // ... (resto de tus funciones como generarPdf, etc.) ...
    
    private function guardarFirma($dataURL, $tipo) {
        if (empty($dataURL) || strpos($dataURL, 'data:image/png;base64,') !== 0) {
            return null; // No es un Data URL válido
        }

        // Decodificar la imagen
        $imgData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $dataURL));
        
        $directorio = __DIR__ . '/../../public/uploads/firmas/';
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $fileName = 'firma_' . $tipo . '_' . uniqid() . '.png';
        $filePath = $directorio . $fileName;

        if (file_put_contents($filePath, $imgData)) {
            return $fileName; // Retorna solo el nombre del archivo
        }

        return null;
    }

    private function guardarFotos($files, $descripciones, $directorio) {
        $rutas = [];
        if (!is_dir($directorio)) { mkdir($directorio, 0777, true); }
        foreach ($files['tmp_name'] as $key => $tmpName) {
            if ($files['error'][$key] === UPLOAD_ERR_OK) {
                $nombreArchivo = 'foto_' . uniqid() . '_' . basename($files['name'][$key]);
                if (move_uploaded_file($tmpName, $directorio . $nombreArchivo)) {
                    $rutas[] = [
                        'ruta' => $nombreArchivo, // MEJORA: Guardar solo el nombre del archivo
                        'descripcion' => $descripciones[$key] ?? ''
                    ];
                }
            }
        }
        return $rutas;
    }

    public function generarPdf() {
        $id = $_GET['id'] ?? null;
        if (!$id) { die("ID de informe no especificado."); }
        

        $datosCompletos = $this->servicioModel->obtenerInformeCompletoPorId($id);
        if (!$datosCompletos) { die("Informe no encontrado."); }

        extract($datosCompletos); 

        
 // --- INICIO DE LA CORRECCIÓN ---
        
             // --- INICIO DE LA CORRECCIÓN ---

            $datos = $_POST; // Recoge todos los datos del formulario
            $directorioFirmas = __DIR__ . '/../../public/uploads/firmas/';
            
            // 1. Guardar la firma del técnico
            $nombreFirmaTecnico = $this->guardarFirma(
                $datos['firma_tecnico_data'] ?? null, 
                'tecnico', 
                $directorioFirmas
            );

            // 2. Guardar la firma del cliente
            $nombreFirmaCliente = $this->guardarFirma(
                $datos['firma_cliente_data'] ?? null, 
                'cliente', 
                $directorioFirmas
            );

            // 3. La validación ahora es más clara
            if ($nombreFirmaTecnico === null || $nombreFirmaCliente === null) {
                // Si alguna firma falló, redirigir con el error
                header('Location: /Softgenn/public/index.php?action=crear_informe&error=firma_invalida');
                exit();
            }

            // 4. Asignar los nombres de archivo a los datos que irán al modelo
            $datos['ser_firma_tecnico'] = $nombreFirmaTecnico;
            $datos['ser_firma_cliente'] = $nombreFirmaCliente;
            
            // --- FIN DE LA CORRECCIÓN ---

            // El resto de la lógica para guardar fotos e informe permanece igual
            $directorioFotos = __DIR__ . '/../../public/uploads/fotos/';
            $rutasFotos = $this->guardarFotos($_FILES['fotos'] ?? [], $_POST['descripciones_fotos'] ?? [], $directorioFotos);

            $idServicio = $this->servicioModel->guardarInformeCompleto($datos, $rutasFotos);

            if ($idServicio) {
                // ÉXITO: Redirigir a la gestión de informes
                header('Location: /Softgenn/public/index.php?action=gestionar_informes&status=creado');
                exit();
            } else {
                // ERROR: Redirigir con error de base de datos
                header('Location: /Softgenn/public/index.php?action=crear_informe&error=db');
                exit();
            }
        
    

        // --- FIN DE LA CORRECCIÓN ---

        ob_start();
        // Las variables $rutaFirmaCliente y $rutaFirmaTecnico ahora estarán disponibles aquí
        require_once '../app/views/informes/reporte_pdf.php';
        $html = ob_get_clean();

        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode'   => 'utf-8',
                'format' => 'A4',
                'tempDir' => __DIR__ . '/../../tmp/mpdf' // Asegúrate de que este directorio existe y tiene permisos de escritura
            ]);

            $mpdf->WriteHTML($html);
            $mpdf->Output('reporte_servicio_' . $id . '.pdf', 'I');
            exit;

        } catch (\Mpdf\MpdfException $e) {
            die("Error al generar el PDF: " . $e->getMessage());
        }
    }




}
