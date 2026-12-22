
<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OrderNumberGenerator
{
    public function generate(string $prefix = 'ORD'): string
    {
        $prefix = strtoupper(trim($prefix));

        if (! preg_match('/\A[A-Z][A-Z0-9]{0,9}\z/', $prefix)) {
            throw new InvalidArgumentException(
                'Prefix must start with a letter and contain only letters and numbers (maximum 10 characters).'
            );
        }

        $date = now()->format('Ymd');
        $sequenceKey = "{$prefix}:{$date}";

        return DB::transaction(function () use ($prefix, $date, $sequenceKey) {
            $now = now();

            DB::table('order_number_sequences')->insertOrIgnore([
                'sequence_key' => $sequenceKey,
                'current_value' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = DB::table('order_number_sequences')
                ->where('sequence_key', $sequenceKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new RuntimeException(
                    'Unable to initialize the order number sequence.'
                );
            }

            $nextValue = (int) $sequence->current_value + 1;

            DB::table('order_number_sequences')
                ->where('sequence_key', $sequenceKey)
                ->update([
                    'current_value' => $nextValue,
                    'updated_at' => now(),
                ]);

            return sprintf(
                '%s-%s-%06d',
                $prefix,
                $date,
                $nextValue
            );
        }, attempts: 3);
    }
}
