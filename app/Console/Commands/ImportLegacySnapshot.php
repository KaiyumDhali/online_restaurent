<?php
namespace App\Console\Commands;
use App\Services\LegacyImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
class ImportLegacySnapshot extends Command {
    protected $signature='restaurant:legacy-import {directory} {--apply : Commit to the empty restaurant_migration database}';
    protected $description='Validate or import an exported desktop snapshot into an isolated staging database';
    public function handle(): int {
        if(DB::connection()->getDatabaseName()!=='restaurant_migration') {
            $this->error('Use the dedicated restaurant_migration staging database.'); return 1;
        }
        try {
            $importer=new LegacyImporter;
            $importer->load($this->argument('directory'));
            $result=DB::transaction(function() use($importer) {
                $r=$importer->run();
                if(!$this->option('apply')) throw new PreviewComplete($r);
                return $r;
            });
            $this->info('Staging import committed.');
        } catch(PreviewComplete $e) {
            $result=$e->result; $this->info('Validation completed and rolled back.');
        } catch(Throwable $e) {
            $this->error($e->getMessage()); return 1;
        }
        $this->table(['Measure','Count'],collect($result)->map(fn($v,$k)=>[$k,$v])->values()->all());
        return 0;
    }
}
class PreviewComplete extends \RuntimeException {
    public function __construct(public array $result) { parent::__construct('Preview complete'); }
}