import { Head, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    BarChart3,
    CheckCircle2,
    Clock3,
    Database,
    FileCode2,
    FileJson,
    ListChecks,
    TerminalSquare,
    UploadCloud,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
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
    jsonContract: JsonContract;
    sources: ImportSource[];
    summary: {
        total: number;
        imported: number;
        validated: number;
        failed: number;
    };
};

type JsonField = {
    path: string;
    type: string;
    required: boolean | string;
    description: string;
};

type JsonSection = {
    title: string;
    description: string;
    fields: JsonField[];
};

type JsonContract = {
    version: string;
    sections: JsonSection[];
    rules: string[];
    example: Record<string, unknown>;
};

type ImportSource = {
    key: string;
    label: string;
    path: string;
    description: string;
    status: string;
};

type SharedProps = {
    flash?: {
        status?: string | null;
    };
    errors?: {
        json_file?: string;
        match_json_file?: string;
        source?: string;
        team_statistics_json_file?: string;
        team_json_file?: string;
    };
};

const commands = [
    'docker compose exec -T app php artisan sports:import-json database/data/world-cup-2026-demo.json --dry-run',
    'docker compose exec -T app php artisan sports:import-json database/data/brasileirao-serie-a-demo.json --dry-run',
    'docker compose exec -T app php artisan sports:import-json database/data/world-cup-2026-demo.json',
    'docker compose exec -T app php artisan sports:import-match-json database/data/match-world-cup-2026-missing-group-stage.json --dry-run',
    'docker compose exec -T app php artisan sports:import-team-rosters-json database/data/team-rosters-world-cup-2026-remaining.json --dry-run',
    'docker compose exec -T app php artisan sports:import-team-statistics-json database/data/team-africa-do-sul-statistics.json --dry-run',
    'docker compose exec -T app php artisan sports:import-team-statistics-json database/data/team-argentina-statistics.json --dry-run',
    'docker compose exec -T app php artisan sports:import-team-statistics-json database/data/team-alemanha-statistics.json --dry-run',
];

export default function SportsDataImports({ imports, jsonContract, sources, summary }: Props) {
    const { flash, errors } = usePage<SharedProps>().props;
    const [matchUploadFile, setMatchUploadFile] = useState<File | null>(null);
    const [teamStatisticsUploadFile, setTeamStatisticsUploadFile] = useState<File | null>(null);
    const [teamUploadFile, setTeamUploadFile] = useState<File | null>(null);
    const [uploadFile, setUploadFile] = useState<File | null>(null);
    const [processingKey, setProcessingKey] = useState<string | null>(null);
    const latest = imports[0] ?? null;
    const runSource = (source: ImportSource, mode: 'validate' | 'import') => {
        const key = `${mode}:${source.key}`;
        const endpoint = mode === 'validate' ? '/importacoes/validar' : '/importacoes/importar';

        setProcessingKey(key);
        router.post(endpoint, { source: source.key }, {
            preserveScroll: true,
            onFinish: () => setProcessingKey(null),
        });
    };
    const runMatchUpload = (mode: 'validate' | 'import') => {
        if (! matchUploadFile) {
            return;
        }

        const endpoint = mode === 'validate' ? '/importacoes/jogos/validar' : '/importacoes/jogos/importar';

        setProcessingKey(`match-upload:${mode}`);
        router.post(endpoint, { match_json_file: matchUploadFile }, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setProcessingKey(null),
        });
    };
    const runTeamUpload = (mode: 'validate' | 'import') => {
        if (! teamUploadFile) {
            return;
        }

        const endpoint = mode === 'validate' ? '/importacoes/times/validar' : '/importacoes/times/importar';

        setProcessingKey(`team-upload:${mode}`);
        router.post(endpoint, { team_json_file: teamUploadFile }, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setProcessingKey(null),
        });
    };
    const runTeamStatisticsUpload = (mode: 'validate' | 'import') => {
        if (! teamStatisticsUploadFile) {
            return;
        }

        const endpoint = mode === 'validate' ? '/importacoes/times/estatisticas/validar' : '/importacoes/times/estatisticas/importar';

        setProcessingKey(`team-statistics-upload:${mode}`);
        router.post(endpoint, { team_statistics_json_file: teamStatisticsUploadFile }, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setProcessingKey(null),
        });
    };
    const runUpload = (mode: 'validate' | 'import') => {
        if (! uploadFile) {
            return;
        }

        const endpoint = mode === 'validate' ? '/importacoes/upload/validar' : '/importacoes/upload/importar';

        setProcessingKey(`upload:${mode}`);
        router.post(endpoint, { json_file: uploadFile }, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setProcessingKey(null),
        });
    };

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

            {(flash?.status || errors?.source || errors?.json_file || errors?.team_json_file || errors?.team_statistics_json_file || errors?.match_json_file) && (
                <div className={`mb-6 rounded-lg border p-4 text-sm font-bold ${
                    errors?.source || errors?.json_file || errors?.team_json_file || errors?.team_statistics_json_file || errors?.match_json_file
                        ? 'border-red-300/30 bg-red-500/10 text-red-100'
                        : 'border-[#29c65f]/35 bg-[#29c65f]/12 text-[#9df6b7]'
                }`}>
                    {errors?.source ?? errors?.json_file ?? errors?.team_json_file ?? errors?.team_statistics_json_file ?? errors?.match_json_file ?? flash?.status}
                </div>
            )}

            <div className="mb-6 grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
                <Panel title="Enviar JSON" icon={UploadCloud}>
                    <div className="p-5">
                        <label className="block rounded-lg border border-dashed border-white/16 bg-white/5 p-5 transition hover:border-[#29c65f]/45" htmlFor="jsonFile">
                            <span className="block text-sm font-black text-white">Arquivo JSON</span>
                            <span className="mt-2 block text-sm font-semibold leading-6 text-white/54">
                                Use um arquivo no mesmo formato das bases demo. O limite atual e 5 MB.
                            </span>
                            <input
                                accept=".json,application/json"
                                className="mt-4 block w-full rounded-md border border-white/10 bg-[#071018] px-3 py-3 text-sm font-semibold text-white file:mr-4 file:rounded-md file:border-0 file:bg-[#29c65f] file:px-4 file:py-2 file:text-sm file:font-black file:text-white"
                                id="jsonFile"
                                onChange={(event) => setUploadFile(event.target.files?.[0] ?? null)}
                                type="file"
                            />
                        </label>
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span className="min-w-0 truncate text-sm font-semibold text-white/58">
                                {uploadFile?.name ?? 'Nenhum arquivo selecionado'}
                            </span>
                            <div className="flex gap-2">
                                <ActionButton
                                    disabled={processingKey !== null || ! uploadFile}
                                    label={processingKey === 'upload:validate' ? 'Validando' : 'Validar upload'}
                                    onClick={() => runUpload('validate')}
                                    tone="secondary"
                                />
                                <ActionButton
                                    disabled={processingKey !== null || ! uploadFile}
                                    label={processingKey === 'upload:import' ? 'Importando' : 'Importar upload'}
                                    onClick={() => runUpload('import')}
                                />
                            </div>
                        </div>
                    </div>
                </Panel>

                <Panel title="Importar time" icon={Database}>
                    <div className="p-5">
                        <label className="block rounded-lg border border-dashed border-white/16 bg-white/5 p-5 transition hover:border-[#29c65f]/45" htmlFor="teamJsonFile">
                            <span className="block text-sm font-black text-white">JSON de um time</span>
                            <span className="mt-2 block text-sm font-semibold leading-6 text-white/54">
                                Atualiza dados do time e substitui o elenco quando o arquivo trouxer players.
                            </span>
                            <input
                                accept=".json,application/json"
                                className="mt-4 block w-full rounded-md border border-white/10 bg-[#071018] px-3 py-3 text-sm font-semibold text-white file:mr-4 file:rounded-md file:border-0 file:bg-[#29c65f] file:px-4 file:py-2 file:text-sm file:font-black file:text-white"
                                id="teamJsonFile"
                                onChange={(event) => setTeamUploadFile(event.target.files?.[0] ?? null)}
                                type="file"
                            />
                        </label>
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span className="min-w-0 truncate text-sm font-semibold text-white/58">
                                {teamUploadFile?.name ?? 'Nenhum arquivo de time selecionado'}
                            </span>
                            <div className="flex gap-2">
                                <ActionButton
                                    disabled={processingKey !== null || ! teamUploadFile}
                                    label={processingKey === 'team-upload:validate' ? 'Validando' : 'Validar time'}
                                    onClick={() => runTeamUpload('validate')}
                                    tone="secondary"
                                />
                                <ActionButton
                                    disabled={processingKey !== null || ! teamUploadFile}
                                    label={processingKey === 'team-upload:import' ? 'Importando' : 'Importar time'}
                                    onClick={() => runTeamUpload('import')}
                                />
                            </div>
                        </div>
                        <code className="mt-4 block truncate rounded-md bg-[#071018] px-3 py-2 text-xs font-semibold text-white/54">
                            database/data/team-brasil-demo.json
                        </code>
                    </div>
                </Panel>

                <Panel title="Importar estatisticas do time" icon={BarChart3}>
                    <div className="p-5">
                        <label className="block rounded-lg border border-dashed border-white/16 bg-white/5 p-5 transition hover:border-[#29c65f]/45" htmlFor="teamStatisticsJsonFile">
                            <span className="block text-sm font-black text-white">JSON de estatisticas por equipe</span>
                            <span className="mt-2 block text-sm font-semibold leading-6 text-white/54">
                                Atualiza estatisticas dos jogadores do time. Se o jogador ainda nao existir, ele sera criado com a posicao informada.
                            </span>
                            <input
                                accept=".json,application/json"
                                className="mt-4 block w-full rounded-md border border-white/10 bg-[#071018] px-3 py-3 text-sm font-semibold text-white file:mr-4 file:rounded-md file:border-0 file:bg-[#29c65f] file:px-4 file:py-2 file:text-sm file:font-black file:text-white"
                                id="teamStatisticsJsonFile"
                                onChange={(event) => setTeamStatisticsUploadFile(event.target.files?.[0] ?? null)}
                                type="file"
                            />
                        </label>
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span className="min-w-0 truncate text-sm font-semibold text-white/58">
                                {teamStatisticsUploadFile?.name ?? 'Nenhum arquivo de estatisticas selecionado'}
                            </span>
                            <div className="flex gap-2">
                                <ActionButton
                                    disabled={processingKey !== null || ! teamStatisticsUploadFile}
                                    label={processingKey === 'team-statistics-upload:validate' ? 'Validando' : 'Validar estatisticas'}
                                    onClick={() => runTeamStatisticsUpload('validate')}
                                    tone="secondary"
                                />
                                <ActionButton
                                    disabled={processingKey !== null || ! teamStatisticsUploadFile}
                                    label={processingKey === 'team-statistics-upload:import' ? 'Importando' : 'Importar estatisticas'}
                                    onClick={() => runTeamStatisticsUpload('import')}
                                />
                            </div>
                        </div>
                        <code className="mt-4 block truncate rounded-md bg-[#071018] px-3 py-2 text-xs font-semibold text-white/54">
                            database/data/team-africa-do-sul-statistics.json
                        </code>
                    </div>
                </Panel>

                <Panel title="Importar jogos/resultados" icon={ListChecks}>
                    <div className="p-5">
                        <label className="block rounded-lg border border-dashed border-white/16 bg-white/5 p-5 transition hover:border-[#29c65f]/45" htmlFor="matchJsonFile">
                            <span className="block text-sm font-black text-white">JSON de jogos</span>
                            <span className="mt-2 block text-sm font-semibold leading-6 text-white/54">
                                Insere ou altera jogos. Se o jogo virar finished, a classificacao manual dos times e ajustada.
                            </span>
                            <input
                                accept=".json,application/json"
                                className="mt-4 block w-full rounded-md border border-white/10 bg-[#071018] px-3 py-3 text-sm font-semibold text-white file:mr-4 file:rounded-md file:border-0 file:bg-[#29c65f] file:px-4 file:py-2 file:text-sm file:font-black file:text-white"
                                id="matchJsonFile"
                                onChange={(event) => setMatchUploadFile(event.target.files?.[0] ?? null)}
                                type="file"
                            />
                        </label>
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <span className="min-w-0 truncate text-sm font-semibold text-white/58">
                                {matchUploadFile?.name ?? 'Nenhum arquivo de jogos selecionado'}
                            </span>
                            <div className="flex gap-2">
                                <ActionButton
                                    disabled={processingKey !== null || ! matchUploadFile}
                                    label={processingKey === 'match-upload:validate' ? 'Validando' : 'Validar jogos'}
                                    onClick={() => runMatchUpload('validate')}
                                    tone="secondary"
                                />
                                <ActionButton
                                    disabled={processingKey !== null || ! matchUploadFile}
                                    label={processingKey === 'match-upload:import' ? 'Importando' : 'Importar jogos'}
                                    onClick={() => runMatchUpload('import')}
                                />
                            </div>
                        </div>
                        <code className="mt-4 block truncate rounded-md bg-[#071018] px-3 py-2 text-xs font-semibold text-white/54">
                            database/data/match-escocia-brasil-result.json
                        </code>
                    </div>
                </Panel>

                <Panel title="Fontes disponiveis" icon={FileJson}>
                    <div className="grid gap-px bg-white/8">
                        {sources.map((source) => (
                            <div key={source.key} className="bg-[#111a24] p-5">
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <span className="inline-flex rounded-md bg-white/8 px-3 py-1 text-xs font-black uppercase text-white/48">
                                            {source.status}
                                        </span>
                                        <h2 className="mt-3 text-lg font-black text-white">{source.label}</h2>
                                        <p className="mt-2 text-sm font-semibold leading-6 text-white/56">{source.description}</p>
                                        <code className="mt-4 block truncate rounded-md bg-[#071018] px-3 py-2 text-xs font-semibold text-white/54">
                                            {source.path}
                                        </code>
                                    </div>
                                    <div className="flex shrink-0 gap-2">
                                        <ActionButton
                                            disabled={processingKey !== null}
                                            label={processingKey === `validate:${source.key}` ? 'Validando' : 'Validar'}
                                            onClick={() => runSource(source, 'validate')}
                                            tone="secondary"
                                        />
                                        <ActionButton
                                            disabled={processingKey !== null}
                                            label={processingKey === `import:${source.key}` ? 'Importando' : 'Importar'}
                                            onClick={() => runSource(source, 'import')}
                                        />
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                </Panel>
            </div>

            <Panel title={`Contrato JSON v${jsonContract.version}`} icon={FileCode2} className="mb-6">
                <div className="grid gap-6 p-5 xl:grid-cols-[1fr_360px]">
                    <div className="space-y-5">
                        {jsonContract.sections.map((section) => (
                            <ContractSection key={section.title} section={section} />
                        ))}
                    </div>
                    <div className="space-y-5">
                        <div className="rounded-lg border border-white/10 bg-white/5 p-5">
                            <h3 className="text-base font-black text-white">Regras de validacao</h3>
                            <ul className="mt-4 space-y-3 text-sm font-semibold leading-6 text-white/60">
                                {jsonContract.rules.map((rule) => (
                                    <li key={rule} className="flex gap-3">
                                        <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#29c65f]" aria-hidden="true" />
                                        <span>{rule}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                        <div className="rounded-lg border border-white/10 bg-white/5 p-5">
                            <h3 className="text-base font-black text-white">Exemplo minimo</h3>
                            <pre className="mt-4 max-h-[520px] overflow-auto rounded-md bg-[#071018] p-4 text-xs font-semibold leading-5 text-white/68">
                                {JSON.stringify(jsonContract.example, null, 2)}
                            </pre>
                        </div>
                    </div>
                </div>
            </Panel>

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

function ContractSection({ section }: { section: JsonSection }) {
    return (
        <div className="overflow-hidden rounded-lg border border-white/10 bg-white/5">
            <header className="border-b border-white/8 px-5 py-4">
                <h3 className="text-base font-black text-white">{section.title}</h3>
                <p className="mt-2 text-sm font-semibold leading-6 text-white/54">{section.description}</p>
            </header>
            <div className="overflow-x-auto">
                <table className="min-w-[720px] w-full text-left text-sm">
                    <thead className="border-b border-white/8 text-xs uppercase text-white/38">
                        <tr>
                            <th className="px-5 py-3 font-black">Campo</th>
                            <th className="px-5 py-3 font-black">Tipo</th>
                            <th className="px-5 py-3 font-black">Obrigatorio</th>
                            <th className="px-5 py-3 font-black">Descricao</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-white/8">
                        {section.fields.map((field) => (
                            <tr key={`${section.title}-${field.path}`}>
                                <td className="px-5 py-3 align-top">
                                    <code className="rounded bg-[#071018] px-2 py-1 text-xs font-bold text-[#9df6b7]">{field.path}</code>
                                </td>
                                <td className="px-5 py-3 align-top font-semibold text-white/66">{field.type}</td>
                                <td className="px-5 py-3 align-top">
                                    <RequiredBadge value={field.required} />
                                </td>
                                <td className="px-5 py-3 align-top font-semibold leading-6 text-white/58">{field.description}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

function RequiredBadge({ value }: { value: boolean | string }) {
    if (value === true) {
        return <span className="rounded-md bg-[#29c65f]/14 px-2 py-1 text-xs font-black text-[#9df6b7]">Sim</span>;
    }

    if (typeof value === 'string') {
        return <span className="rounded-md bg-amber-400/12 px-2 py-1 text-xs font-black text-amber-100">{value}</span>;
    }

    return <span className="rounded-md bg-white/8 px-2 py-1 text-xs font-black text-white/48">Nao</span>;
}

function Panel({
    title,
    icon: Icon,
    children,
    className = '',
}: {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={`overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 ${className}`}>
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Icon className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{title}</h2>
            </header>
            {children}
        </section>
    );
}

function ActionButton({
    disabled,
    label,
    onClick,
    tone = 'primary',
}: {
    disabled: boolean;
    label: string;
    onClick: () => void;
    tone?: 'primary' | 'secondary';
}) {
    const className = tone === 'primary'
        ? 'bg-[#29c65f] text-white hover:bg-[#24b655]'
        : 'border border-white/10 bg-white/5 text-white hover:bg-white/10';

    return (
        <button
            className={`h-10 rounded-md px-4 text-sm font-black transition disabled:cursor-not-allowed disabled:opacity-55 ${className}`}
            disabled={disabled}
            onClick={onClick}
            type="button"
        >
            {label}
        </button>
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
