<?php
declare(strict_types=1);

final class PublicController extends Controller
{
    public function show(string $route): void
    {
        $contactError = null;
        if ($route === 'publico/contacto' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::requireValid();
                $name=trim((string)($_POST['nombre']??'')); $email=trim((string)($_POST['correo']??'')); $subject=trim((string)($_POST['asunto']??'')); $message=trim((string)($_POST['mensaje']??''));
                $subject=str_replace(["\r","\n"],' ',$subject);
                if($name===''||$subject===''||$message===''||strlen($name)>480||strlen($subject)>600||strlen($message)>12000||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Completa todos los campos con información válida.');
                $to=(string)Env::get('MAIL_TO','soporte@fixcontrol.test'); $body="Nombre: {$name}\nCorreo: {$email}\n\n{$message}";
                $sent=@mail($to,'[FixControl] '.$subject,$body,'Reply-To: '.$email."\r\nContent-Type: text/plain; charset=UTF-8");
                if(!$sent) throw new RuntimeException('El servidor no pudo enviar el correo. Configura el servicio de correo en PHP/XAMPP o contacta al administrador.');
                Flash::set('success','Tu mensaje fue enviado correctamente.'); Controller::redirect('publico/contacto');
            } catch(Throwable $e) { $contactError=$e->getMessage(); }
        }
        $viewFile = match($route) {
            'publico/servicios'=>'publico/servicios',
            'publico/nosotros'=>'publico/nosotros',
            'publico/contacto'=>'publico/contacto',
            default=>'publico/index',
        };
        $this->render($viewFile,['currentView'=>$route,'contactError'=>$contactError,'pageTitle'=>match($route){'publico/servicios'=>'Servicios','publico/nosotros'=>'Nosotros','publico/contacto'=>'Contáctenos',default=>'Inicio'}], null);
    }
}
