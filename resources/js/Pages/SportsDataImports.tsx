import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Database,
    FileJson,
    ListChecks,
    TerminalSquare,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { AppShell } from '../Components/AppShell';

type ImportStatus = 'running' | 'validated' | 'imported' | 'failed' | string;

type ImportRecord = {
    id: number;
    competition: {
        name: string;
        slug: string;
    } | null;
    source_path: string;
    source_hash: string | null;
    status: ImportStatus;
    dry_run: boolean;
    teams_count: number;
    matches_count: number;
    error_message: string | null;
    errors: string[];
    started_at: string | null;
    finished_at: string | null;
    created_at: string | null;
};

type Props = {
    imports: ImportRecord[];
    summary: {
        total: number;
        imported: number;
        validated: number;
        failed: number;
    };
};

const commands = [
    'docker compose exec -T app php artisan sports:import-json database/data/world-cup-2026-demo.json --dry-run',
    'docker compose exec -T app php artisan sports:import-json database/data/brasileirao-serie-a-demo.json --dry-run',
    'docker compose exec -T app php artisan sports:import-json database/data/world-cup-2026-demo.json',
];

export default function SportsDataImports({ imports, summary }: Props) {
    const latest = imports[0] ?? null;

    return (
        <AppShell competitionName="Importacoes">
            <Head title="Importacoes" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Dados esportivos</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Historico de importacoes</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Acompanhe validacoes, importacoes reais, falhas e contagens geradas pelos arquivos JSON.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <Metric icon={Database} label="Total" value={summary.total} />
                        <Metric icon={CheckCircle2} label="Importadas" value={summary.imported} />
                        <Metric icon={ListChecks} label="Validadas" value={summary.validated} />
                        <Metric icon={XCircle} label="Falhas" value={summary.failed} />
                    </div>
                </div>
            </section>

            <div className="grid gap-6 xl:grid-cols-[1fr_380px]">
                <Panel title="Ultimas execucoes" icon={FileJson}>
                    {imports.length ? (
                        <div className="overflow-x-auto">
                            <table className="min-w-[940px] w-full text-left text-sm">
                                <thead className="border-b border-white/9 text-xs uppercase text-white/42">
                                    <tr>
                                        <th className="px-5 py-4 font-black">Status</th>
                                        <th className="px-5 py-4 font-black">Arquivo</th>
                                        <th className="px-5 py-4 font-black">Competicao</th>
                                        <th className="px-5 py-4 font-black">Times</th>
                                        <th className="px-5 py-4 font-black">Jogos</th>
                                        <th className="px-5 py-4 font-black">Finalizado</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-white/8">
                                    {imports.map((item) => (
                                        <tr key={item.id} className="text-white">
                                            <td className="px-5 py-4 align-top">
                                                <StatusBadge status={item.status} dryRun={item.dry_run} />
                                            </td>
                                            <td className="max-w-[340px] px-5 py-4 align-top">
                                                <span className="block truncate font-semibold">{fileName(item.source_path)}</span>
                                                <span className="mt-1 block truncate text-xs font-semibold text-white/42">{item.source_hash?.slice(0, 12) ?? 'sem hash'}</span>
                                            </td>
                                            <td className="px-5 py-4 align-top text-white/70">{item.competition?.name ?? '-'}</td>
                                            <td className="px-5 py-4 align-top font-black">{item.teams_count}</td>
                                            <td className="px-5 py-4 align-top font-black">{item.matches_count}</td>
                                            <td className="px-5 py-4 align-top text-white/58">{formatDate(item.finished_at ?? item.created_at)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="p-6 text-sm font-semibold leading-6 text-white/58">
                            Nenhuma importacao registrada ainda. Rode um dry-run pelo terminal para criar o primeiro historico.
                        </div>
                    )}
                </Panel>

                <div className="space-y-6">
                    <Panel title="Ultimo status" icon={latest?.status === 'failed' ? AlertTriangle : Clock3}>
                        <div className="p-5">
                            {latest ? (
                                <>
                                    <StatusBadge status={latest.status} dryRun={latest.dry_run} />
                                    <dl className="mt-5 space-y-4 text-sm">
                                        <Detail label="Arquivo" value={fileName(latest.source_path)} />
                                        <Detail label="Hash" value={latest.source_hash?.slice(0, 16) ?? 'Nao gerado'} />
                                        <Detail label="Times" value={String(latest.teams_count)} />
                                        <Detail label="Jogos" value={String(latest.matches_count)} />
                                    </dl>
                                    {latest.errors.length > 0 && (
                                        <div className="mt-5 rounded-md border border-red-400/25 bg-red-500/10 p-4">
                                            <p className="text-sm font-black text-red-100">Erros encontrados</p>
                                            <ul className="mt-3 space-y-2 text-xs font-semibold leading-5 text-red-100/78">
                                                {latest.errors.slice(0, 4).map((error) => (
                                                    <li key={error}>{error}</li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                </>
                            ) : (
                                <p className="text-sm font-semibold leading-6 text-white/58">Sem execucoes registradas.</p>
                            )}
                        </div>
                    </Panel>

                    <Panel title="Comandos uteis" icon={TerminalSquare}>
                        <div className="space-y-3 p-5">
                            {commands.map((command) => (
                                <code key={command} className="block overflow-x-auto rounded-md border border-white/10 bg-[#071018] p-3 text-xs font-semibold leading-5 text-white/70">
                                    {command}
                                </code>
                            ))}
                        </div>
                    </Panel>
                </div>
            </div>
        </AppShell>
    );
}

function StatusBadge({ status, dryRun }: { status: ImportStatus; dryRun: boolean }) {
    const config = statusConfig(status);

    return (
        <span className={`inline-flex items-center gap-2 rounded-md border px-3 py-2 text-xs font-black ${config.className}`}>
            <config.icon className="h-4 w-4" aria-hidden="true" />
            {config.label}
            {dryRun && <span className="rounded bg-white/12 px-2 py-0.5">dry-run</span>}
        </span>
    );
}

function statusConfig(status: ImportStatus): { label: string; icon: LucideIcon; className: string } {
    if (status === 'imported') {
        return { label: 'Importada', icon: CheckCircle2, className: 'border-[#29c65f]/35 bg-[#29c65f]/12 text-[#7ef2a5]' };
    }

    if (status === 'validated') {
        return { label: 'Validada', icon: ListChecks, className: 'border-sky-300/30 bg-sky-400/10 text-sky-100' };
    }

    if (status === 'failed') {
        return { label: 'Falhou', icon: XCircle, className: 'border-red-300/30 bg-red-500/10 text-red-100' };
    }

    return { label: 'Executando', icon: Clock3, className: 'border-amber-300/30 bg-amber-400/10 text-amber-100' };
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs font-black uppercase text-white/38">{label}</dt>
            <dd className="mt-1 break-words font-semibold text-white">{value}</dd>
        </div>
    );
}

function Metric({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: number }) {
    return (
        <div className="min-w-28 rounded-md border border-white/10 bg-white/5 p-4 text-white">
            <Icon className="mb-3 h-5 w-5 text-[#29c65f]" />
            <span className="block text-2xl font-black">{value}</span>
            <span className="mt-1 block text-xs font-bold uppercase text-white/50">{label}</span>
        </div>
    );
}

function Panel({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Icon className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{title}</h2>
            </header>
            {children}
        </section>
    );
}

function fileName(path: string) {
    return path.split('/').pop() ?? path;
}

function formatDate(value?: string | null) {
    if (! value) {
        return '-';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        month: 'short',
    }).format(new Date(value));
}
