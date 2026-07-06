import { Head } from '@inertiajs/react';
import { Building2, ChevronRight } from 'lucide-react';

type Workspace = {
    name: string;
    hostname: string | null;
    url: string;
};

type Props = {
    workspaces: Workspace[];
};

export default function ChooseWorkspace({ workspaces }: Props) {
    return (
        <>
            <Head title="Choose a workspace" />

            <div className="flex flex-col gap-3">
                {workspaces.map((w) => (
                    <a
                        key={w.url}
                        href={w.url}
                        className="flex items-center gap-3 rounded-xl border border-border bg-card p-4 text-left transition hover:border-foreground/30 hover:bg-muted/40"
                    >
                        <div className="flex size-10 items-center justify-center rounded-lg bg-muted">
                            <Building2 className="size-5 text-muted-foreground" />
                        </div>
                        <div className="flex-1">
                            <div className="font-medium">{w.name}</div>
                            {w.hostname && (
                                <div className="text-xs text-muted-foreground">
                                    {w.hostname}
                                </div>
                            )}
                        </div>
                        <ChevronRight className="size-4 text-muted-foreground" />
                    </a>
                ))}
            </div>
        </>
    );
}

ChooseWorkspace.layout = {
    title: 'Choose a workspace',
    description: 'Your email has access to more than one workspace',
};
