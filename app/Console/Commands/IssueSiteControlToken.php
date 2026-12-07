<?php

namespace App\Console\Commands;

use App\Mcp\Servers\SiteControlServer;
use App\Models\Admin;
use Illuminate\Console\Command;

class IssueSiteControlToken extends Command
{
    protected $signature = 'site-control:token {admin? : Admin id or email; the first admin when left out}
                            {--name=site-control-agent : A label for the token}
                            {--plain : Print the token alone, for a script to read}';

    protected $description = 'Issue the token an AI agent uses to reach the site control MCP server';

    public function handle(): int
    {
        $needle = $this->argument('admin');

        $admin = Admin::query()
            ->when(is_numeric($needle), fn ($query) => $query->whereKey((int) $needle))
            ->when(is_string($needle) && ! is_numeric($needle), fn ($query) => $query->where('email', $needle))
            ->orderBy('id')
            ->first();

        if ($admin === null) {
            $this->components->error('No admin matched.');

            return self::FAILURE;
        }

        // One token per label: issuing again revokes the previous one.
        $admin->tokens()->where('name', (string) $this->option('name'))->delete();

        $token = $admin->createToken((string) $this->option('name'), [SiteControlServer::TOKEN_ABILITY]);

        if ($this->option('plain')) {
            $this->line($token->plainTextToken);

            return self::SUCCESS;
        }

        $this->components->info("Token issued for {$admin->email}. It can reach the site control tools and nothing else.");
        $this->line('  <fg=gray>Copy these into the .env of the agent app — the token is shown once:</>');
        $this->newLine();
        $this->line('  SITE_CONTROL_MCP_URL='.route('mcp.site-control'));
        $this->line('  SITE_CONTROL_MCP_TOKEN='.$token->plainTextToken);
        $this->newLine();

        return self::SUCCESS;
    }
}
