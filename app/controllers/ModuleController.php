<?php
declare(strict_types=1);

final class ModuleController extends Controller
{
    public function index(string $route): void
    {
        require_once dirname(__DIR__) . '/config/modules.php';
        require_once dirname(__DIR__) . '/models/ModuleRepository.php';
        $definition = ModuleRegistry::get($route);
        if (!$definition) { self::renderError(404); return; }

        if (!empty($definition['permission']) && !Auth::can($definition['permission'])) { self::renderError(403); return; }
        $repository = new ModuleRepository();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::requireValid();
                $action = (string) ($_POST['_action'] ?? 'save');
                if ($action === 'delete') {
                    if (empty($_POST['confirm_delete'])) throw new InvalidArgumentException('Confirma la desactivación del registro.');
                    $repository->deactivate($definition, (string) ($_POST['id'] ?? ''));
                    Flash::set('success', 'El registro fue desactivado correctamente.');
                } else {
                    if ($action === 'save' && empty($definition['create']) && empty($definition['update'])) throw new RuntimeException('Este módulo es de solo consulta.');
                    $id = trim((string) ($_POST['_id'] ?? ''));
                    if (!empty($definition['own_profile'])) $id = (string) Auth::id();
                    if ($id !== '' && empty($definition['update'])) throw new RuntimeException('No tienes permiso para modificar este registro.');
                    if ($id === '' && empty($definition['create'])) throw new RuntimeException('No tienes permiso para crear registros en este módulo.');
                    if (!empty($definition['own_profile'])) $id = (string) Auth::id();
                    $repository->save($definition, $_POST, $id !== '' ? $id : null);
                    Flash::set('success', $id !== '' ? 'Los cambios se guardaron correctamente.' : 'El registro se creó correctamente.');
                }
            } catch (Throwable $e) {
                Flash::set('danger', $e->getMessage());
                self::redirect($route, isset($_POST['_id']) && $_POST['_id'] !== '' ? ['edit'=>$_POST['_id']] : []);
            }
            self::redirect($route);
        }

        $editRecord = null;
        if (!empty($definition['own_profile'])) {
            $editRecord = $repository->findForEdit($definition, (string) Auth::id());
        }
        if (!empty($_GET['edit']) && !empty($definition['update'])) {
            $editRecord = $repository->findForEdit($definition, (string) $_GET['edit']);
            if (!$editRecord) Flash::set('warning', 'No se encontró el registro solicitado o no tienes acceso a él.');
        }
        $result = $repository->paginate($definition, trim((string) ($_GET['q'] ?? '')), max(1, (int) ($_GET['page'] ?? 1)));
        $lookups = [];
        foreach ($definition['fields'] as $field) {
            if (!empty($field['lookup'])) $lookups[$field['lookup']] = ModuleRegistry::lookup($field['lookup']);
        }
        $data = [
            'pageTitle'=>$definition['title'], 'pageDescription'=>$definition['description'],
            'currentRole'=>Auth::role(), 'currentView'=>$route, 'definition'=>$definition,
            'rows'=>$result['rows'], 'pagination'=>$result, 'search'=>trim((string) ($_GET['q'] ?? '')),
            'editRecord'=>$editRecord, 'lookups'=>$lookups,
        ];
        $this->render('compartido/module', $data, 'panel');
    }
}
