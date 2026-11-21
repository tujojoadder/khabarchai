<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountResetPassword extends Notification
{
    public function __construct(public string $role, public string $token) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $broker = ['user' => 'users', 'restaurant' => 'restaurants', 'admin' => 'admins'][$this->role];
        $minutes = config('auth.passwords.'.$broker.'.expire');

        return (new MailMessage)
            ->subject('পাসওয়ার্ড পরিবর্তনের লিংক — KhabarChai')
            ->greeting('আসসালামু আলাইকুম!')
            ->line('আপনার অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তনের অনুরোধ এসেছে।')
            ->action('পাসওয়ার্ড পরিবর্তন করুন', route('account.password.reset', ['role' => $this->role, 'token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]))
            ->line('এই লিংকটি '.$minutes.' মিনিট পর্যন্ত ব্যবহার করা যাবে।')
            ->line('অনুরোধ না করে থাকলে এই ইমেইল উপেক্ষা করুন।');
    }
}
