<?php

namespace App\Models;

use Database\Factories\ContactInfoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactInfo extends Model
{
    /** @use HasFactory<ContactInfoFactory> */
    use HasFactory;

    protected $table = 'contact_info';

    protected $fillable = [
        'phone',
        'whatsapp',
        'email',
        'working_hours',
    ];

    /**
     * Singleton helper to get or initialize default contact info record.
     */
    public static function instance(): self
    {
        return static::firstOrCreate([], [
            'phone' => '+20 2 3344 5566',
            'whatsapp' => '+20 10 9876 5432',
            'email' => 'support@baytfolio.com',
            'working_hours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
        ]);
    }
}
