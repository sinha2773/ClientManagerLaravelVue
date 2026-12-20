<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'name',
        'provider_id',
        'registrar',
        'registration_date',
        'expiry_date',
        'last_billing_date',
        'auto_renew',
        'status',
        'price',
        'payment_status',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'expiry_date' => 'date',
        'last_billing_date' => 'date',
        'auto_renew' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function sslCertificate(): HasOne
    {
        return $this->hasOne(SslCertificate::class);
    }

    public function hostingService(): HasOne
    {
        return $this->hasOne(HostingService::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'service_id')->where('service_type', 'domain');
    }

    /**
     * Domains for the searchable picker, with the client name to search and show.
     */
    public static function pickerOptions(): array
    {
        return static::with('client:id,name')
            ->select('id', 'name', 'client_id')
            ->orderBy('name')
            ->get()
            ->map(fn (self $domain) => [
                'id' => $domain->id,
                'name' => $domain->name,
                'client_name' => $domain->client?->name,
            ])
            ->all();
    }

    public function isExpiringSoon()
    {
        return $this->expiry_date->diffInDays(now()) <= 30;
    }
}
