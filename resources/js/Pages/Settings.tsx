import { Head, Link } from '@inertiajs/react';
import { Bell, RotateCcw, Settings as SettingsIcon, ShieldCheck, Table2, Volume2 } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { useUserPreferences, type UserPreferences } from '../Hooks/useUserPreferences';

type CompetitionOption = {
    name: string;
    slug: string;
};

type Props = {
    competitions: CompetitionOption[];
};

export default function Settings({ competitions }: Props) {
    const { preferences, updatePreference, resetPreferences } = useUserPreferences();
    const defaultCompetition = competitions.find((competition) => competition.slug === preferences.defaultCompetition);

    return (
        <AppShell competitionName="Configuracoes">
            <Head title="Configuracoes" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Preferencias locais</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Ajustes do Arena ABS</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Configure alertas, visualizacao e competicao padrao neste navegador. Depois essas preferencias podem ir para o perfil do usuario.
                        </p>
                    </div>
                    <button
                        className="inline-flex h-11 items-center gap-2 rounded-md border border-white/10 bg-white/5 px-4 text-sm font-black text-white transition hover:bg-white/10"
                        onClick={resetPreferences}
                        type="button"
                    >
                        <RotateCcw className="h-4 w-4" />
                        Restaurar
                    </button>
                </div>
            </section>

            <section className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                <Panel title="Competicao padrao" icon={ShieldCheck}>
                    <label className="block text-sm font-black text-white" htmlFor="defaultCompetition">
                        Abrir primeiro
                    </label>
                    <select
                        className="mt-3 h-12 w-full rounded-md border border-white/10 bg-[#0d1720] px-4 text-sm font-semibold text-white outline-none focus:border-[#29c65f]/60"
                        id="defaultCompetition"
                        onChange={(event) => updatePreference('defaultCompetition', event.target.value)}
                        value={preferences.defaultCompetition}
                    >
                        {competitions.map((competition) => (
                            <option key={competition.slug} value={competition.slug}>
                                {competition.name}
                            </option>
                        ))}
                    </select>
                    <p className="mt-4 text-sm font-semibold leading-6 text-white/58">
                        Atual: {defaultCompetition?.name ?? 'Copa do Mundo 2026'}
                    </p>
                    <Link
                        className="mt-5 inline-flex h-10 items-center rounded-md bg-[#29c65f] px-4 text-sm font-black text-white"
                        href={preferences.defaultCompetition === 'copa-do-mundo-2026' ? '/' : `/competicoes/${preferences.defaultCompetition}`}
                    >
                        Abrir competicao padrao
                    </Link>
                </Panel>

                <Panel title="Alertas e experiencia" icon={SettingsIcon}>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <ToggleCard
                            description="Mostra jogos futuros de favoritos como prioridade."
                            enabled={preferences.matchNotifications}
                            icon={Bell}
                            label="Alertas de jogos"
                            onChange={(value) => updatePreference('matchNotifications', value)}
                        />
                        <ToggleCard
                            description="Prepara o app para um resumo diario de competicoes."
                            enabled={preferences.dailyDigest}
                            icon={ShieldCheck}
                            label="Resumo diario"
                            onChange={(value) => updatePreference('dailyDigest', value)}
                        />
                        <ToggleCard
                            description="Preferencia futura para alertas sonoros em eventos."
                            enabled={preferences.soundAlerts}
                            icon={Volume2}
                            label="Sons de alerta"
                            onChange={(value) => updatePreference('soundAlerts', value)}
                        />
                        <ToggleCard
                            description="Preferencia futura para tabelas com menor espacamento."
                            enabled={preferences.compactTables}
                            icon={Table2}
                            label="Tabelas compactas"
                            onChange={(value) => updatePreference('compactTables', value)}
                        />
                    </div>
                </Panel>
            </section>

            <Panel title="Estado salvo" icon={SettingsIcon} className="mt-6">
                <pre className="overflow-x-auto rounded-md bg-[#071018] p-4 text-xs font-semibold leading-6 text-white/62">
                    {JSON.stringify(preferences, null, 2)}
                </pre>
            </Panel>
        </AppShell>
    );
}

function Panel({
    title,
    icon: Icon,
    children,
    className = '',
}: {
    title: string;
    icon: typeof SettingsIcon;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section className={`overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 ${className}`}>
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Icon className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{title}</h2>
            </header>
            <div className="p-5">{children}</div>
        </section>
    );
}

function ToggleCard({
    description,
    enabled,
    icon: Icon,
    label,
    onChange,
}: {
    description: string;
    enabled: boolean;
    icon: typeof Bell;
    label: string;
    onChange: (value: boolean) => void;
}) {
    return (
        <button
            className={`rounded-lg border p-4 text-left transition ${
                enabled ? 'border-[#29c65f]/60 bg-[#29c65f]/12' : 'border-white/10 bg-white/5 hover:bg-white/8'
            }`}
            onClick={() => onChange(!enabled)}
            type="button"
        >
            <span className="flex items-start justify-between gap-4">
                <span className="grid h-10 w-10 place-items-center rounded-md bg-white/8">
                    <Icon className="h-5 w-5 text-[#29c65f]" />
                </span>
                <span className={`mt-1 h-6 w-11 rounded-full p-1 transition ${enabled ? 'bg-[#29c65f]' : 'bg-white/18'}`}>
                    <span className={`block h-4 w-4 rounded-full bg-white transition ${enabled ? 'translate-x-5' : ''}`} />
                </span>
            </span>
            <strong className="mt-4 block text-base text-white">{label}</strong>
            <span className="mt-2 block text-sm font-semibold leading-6 text-white/56">{description}</span>
        </button>
    );
}
