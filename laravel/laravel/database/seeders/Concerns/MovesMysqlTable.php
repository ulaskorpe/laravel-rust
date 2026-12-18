<?php

namespace Database\Seeders\Concerns;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

trait MovesMysqlTable
{
    /**
     * Copy one mysql table into a sqlite connection, then drop the mysql table.
     * The copy is skipped when the sqlite table already holds the same id range.
     *
     * @param  list<string>  $columns
     */
    protected function moveTable(string $table, array $columns, string $connection): void
    {
        $source = DB::connection('mysql');

        if (! Schema::connection('mysql')->hasTable($table)) {
            return;
        }

        $destination = DB::connection($connection);
        $sourceSignature = $this->tableSignature($source, $table);
        $destinationSignature = $this->tableSignature($destination, $table);

        if ($sourceSignature[0] === 0) {
            Schema::connection('mysql')->dropIfExists($table);
            $this->command?->info("{$table}: removed the empty mysql table.");

            return;
        }

        if ($destinationSignature !== $sourceSignature) {
            if ($destinationSignature[0] > 0) {
                throw new RuntimeException("{$table} already has {$destinationSignature[0]} sqlite rows and {$sourceSignature[0]} mysql rows. Refusing to overwrite either side.");
            }

            $destination->transaction(function () use ($source, $destination, $table, $columns): void {
                $source->table($table)->orderBy('id')->chunkById(500, function ($rows) use ($destination, $table, $columns): void {
                    $payload = [];

                    foreach ($rows as $row) {
                        $record = [];

                        foreach ($columns as $column) {
                            $record[$column] = $row->{$column};
                        }

                        $payload[] = $record;
                    }

                    $destination->table($table)->insert($payload);
                });
            });

            $destinationSignature = $this->tableSignature($destination, $table);

            if ($destinationSignature !== $sourceSignature) {
                throw new RuntimeException("{$table} copy mismatch. MySQL {$sourceSignature[0]} rows, sqlite {$destinationSignature[0]} rows.");
            }
        }

        Schema::connection('mysql')->dropIfExists($table);
        $this->command?->info("Moved {$table} ({$sourceSignature[0]} rows) into the {$connection} sqlite database.");
    }

    /**
     * @return array{0: int, 1: int|null, 2: int|null}
     */
    private function tableSignature(Connection $connection, string $table): array
    {
        $row = $connection->table($table)
            ->selectRaw('COUNT(*) as aggregate, MIN(id) as min_id, MAX(id) as max_id')
            ->first();

        return [
            (int) $row->aggregate,
            $row->min_id === null ? null : (int) $row->min_id,
            $row->max_id === null ? null : (int) $row->max_id,
        ];
    }
}
