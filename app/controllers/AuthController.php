<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function login(string $route): void
    {
        if (Auth::check()) self::redirect(Auth::role() . '/dashboard');
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::requireValid();
                $email = trim((string) ($_POST['correo_usu'] ?? ''));
                $password = (string) ($_POST['contra'] ?? '');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') throw new InvalidArgumentException('Ingresa un correo válido y tu contraseña.');
                // Limitación progresiva básica por dirección IP + correo.
                $rate = Database::connection()->prepare('SELECT COUNT(*) FROM login_intento WHERE correo_ingresado=:email AND ip_address=:ip AND exitoso=0 AND fecha_intento >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
                $rate->execute(['email'=>$email,'ip'=>(string)($_SERVER['REMOTE_ADDR']??'')]);
                if ((int)$rate->fetchColumn() >= 8) throw new RuntimeException('Se alcanzó el límite temporal de intentos. Intenta nuevamente en 15 minutos.');
                if (!Auth::attempt($email, $password)) throw new InvalidArgumentException('Las credenciales no son correctas o la cuenta está inactiva.');
                Flash::set('success', 'Bienvenido/a, ' . current_user_name() . '.');
                self::redirect(Auth::role() . '/dashboard');
            } catch (Throwable $e) { $error = $e->getMessage(); }
        }
        $this->render('auth/login', ['pageTitle'=>'Iniciar sesión','error'=>$error], 'auth');
    }

    public function register(string $route): void
    {
        if (Auth::check()) self::redirect(Auth::role() . '/dashboard');
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::requireValid();
                $cc = trim((string)($_POST['cc']??''));
                $nombre = trim((string)($_POST['nom_usu']??''));
                $apellido = trim((string)($_POST['apellido_usu']??''));
                $email = trim((string)($_POST['correo_usu']??''));
                $password = (string)($_POST['contra']??'');
                $phone = trim((string)($_POST['tel_usu']??''));
                $address = trim((string)($_POST['direccion_usu']??''));
                $nit = trim((string)($_POST['nit']??''));
                $postal = trim((string)($_POST['codigo_postal']??''));
                if ($cc===''||$nombre===''||$apellido===''||$phone===''||$address===''||$nit===''||$postal==='') throw new InvalidArgumentException('Completa todos los campos obligatorios.');
                if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('El correo no es válido.');
                if (strlen($password)<10) throw new InvalidArgumentException('La contraseña debe tener al menos 10 caracteres.');
                $pdo=Database::connection();
                $stmt=$pdo->prepare('INSERT INTO usuario (cc,nom_usu,apellido_usu,correo_usu,contra,tel_usu,estado_usu,direccion_usu,nit,id_rol,codigo_postal) VALUES (:cc,:nom,:ape,:email,:pass,:tel,1,:dir,:nit,4,:postal)');
                $stmt->execute(['cc'=>$cc,'nom'=>$nombre,'ape'=>$apellido,'email'=>$email,'pass'=>password_hash($password,PASSWORD_ARGON2ID),'tel'=>$phone,'dir'=>$address,'nit'=>$nit,'postal'=>$postal]);
                Flash::set('success','Tu cuenta fue creada. Ya puedes iniciar sesión.');
                self::redirect('auth/login');
            } catch (Throwable $e) { $error = $e instanceof PDOException && $e->getCode()==='23000' ? 'El documento o correo ya están registrados, o la empresa/ciudad no existe.' : $e->getMessage(); }
        }
        require_once dirname(__DIR__) . '/config/modules.php';
        $lookups=['empresas'=>ModuleRegistry::lookup('empresas'),'ciudades'=>ModuleRegistry::lookup('ciudades')];
        $this->render('auth/registro',['pageTitle'=>'Crear cuenta','error'=>$error,'lookups'=>$lookups],'auth');
    }

    public function forgot(string $route): void
    {
        $message = null;
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                Csrf::requireValid();
                $email=trim((string)($_POST['correo_usu']??''));
                if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Ingresa un correo válido.');
                $stmt=Database::connection()->prepare('SELECT cc, correo_usu, nom_usu FROM usuario WHERE correo_usu=:email AND estado_usu=1 LIMIT 1');
                $stmt->execute(['email'=>$email]); $user=$stmt->fetch();
                if ($user) {
                    $token=bin2hex(random_bytes(32)); $hash=hash('sha256',$token);
                    Database::connection()->prepare('UPDATE token_recuperacion SET fecha_uso=NOW() WHERE cc=:cc AND fecha_uso IS NULL')->execute(['cc'=>$user['cc']]);
                    Database::connection()->prepare('INSERT INTO token_recuperacion (cc,token_hash,fecha_creacion,fecha_expiracion) VALUES (:cc,:hash,NOW(),DATE_ADD(NOW(),INTERVAL 1 HOUR))')->execute(['cc'=>$user['cc'],'hash'=>$hash]);
                    $resetUrl = rtrim((string) Env::get('APP_URL', url('publico/index')), '/') . '/auth/restablecer?token=' . urlencode($token);
                    $subject='Restablecer contraseña - ' . APP_NAME;
                    $body="Hola {$user['nom_usu']},\n\nAbre este enlace para restablecer tu contraseña (válido por 1 hora):\n" . $resetUrl . "\n";
                    $headers='Content-Type: text/plain; charset=UTF-8';
                    @mail((string)$user['correo_usu'],$subject,$body,$headers);
                    if (APP_DEBUG) $message='Enlace local de restablecimiento: ' . $resetUrl;
                }
                Flash::set('success','Si el correo está registrado, recibirás instrucciones para recuperar tu cuenta.');
                if ($message) Flash::set('info',$message);
                self::redirect('auth/recuperar');
            } catch(Throwable $e) { $message=$e->getMessage(); }
        }
        $this->render('auth/recuperar',['pageTitle'=>'Recuperar contraseña','error'=>$message],'auth');
    }

    public function reset(string $route): void
    {
        $error=null; $token=(string)($_GET['token']??$_POST['token']??'');
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                Csrf::requireValid();
                $password=(string)($_POST['contra']??''); $confirm=(string)($_POST['confirmar_contra']??'');
                if (strlen($password)<10) throw new InvalidArgumentException('La contraseña debe tener al menos 10 caracteres.');
                if (!hash_equals($password,$confirm)) throw new InvalidArgumentException('Las contraseñas no coinciden.');
                $hash=hash('sha256',$token); $pdo=Database::connection();
                $pdo->beginTransaction();
                $stmt=$pdo->prepare('SELECT id_token,cc FROM token_recuperacion WHERE token_hash=:hash AND fecha_uso IS NULL AND fecha_expiracion>NOW() ORDER BY id_token DESC LIMIT 1 FOR UPDATE');
                $stmt->execute(['hash'=>$hash]); $row=$stmt->fetch();
                if (!$row) throw new InvalidArgumentException('El enlace expiró o ya fue utilizado. Solicita uno nuevo.');
                $pdo->prepare('UPDATE usuario SET contra=:pass,debe_cambiar_contra=0 WHERE cc=:cc')->execute(['pass'=>password_hash($password,PASSWORD_ARGON2ID),'cc'=>$row['cc']]);
                $pdo->prepare('UPDATE token_recuperacion SET fecha_uso=NOW() WHERE id_token=:id')->execute(['id'=>$row['id_token']]);
                $pdo->commit();
                Flash::set('success','Contraseña actualizada. Ya puedes iniciar sesión.'); self::redirect('auth/login');
            } catch(Throwable $e) { if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack(); $error=$e->getMessage(); }
        }
        $this->render('auth/restablecer',['pageTitle'=>'Restablecer contraseña','error'=>$error,'token'=>$token],'auth');
    }

    public function logout(string $route): void
    {
        if ($_SERVER['REQUEST_METHOD']==='POST') Csrf::requireValid();
        Auth::logout();
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        Flash::set('success','Sesión cerrada correctamente.');
        self::redirect('auth/login');
    }
}
