<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification
{
    /**
     * @param  string  $token  password broker token / token del reset password
     */
    public function __construct(public string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Invitation for an account created by an admin: the link is the password reset page
     * Invito per un account creato da un admin: il link porta alla pagina di scelta della password
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Il tuo account su '.config('app.name'))
            ->greeting('Ciao '.$notifiable->name.'!')
            ->line('È stato creato un account per te. Scegli la password per iniziare a usarlo.')
            ->action('Scegli la password', $url)
            ->line("Il link vale {$minutes} minuti. Se è scaduto, usa \"Password dimenticata\" nella pagina di accesso.");
    }
}
