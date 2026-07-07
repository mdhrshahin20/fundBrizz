import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    centralDomain: string;
};

function slugify(value: string): string {
    return value
        .toLowerCase()
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 30);
}

export default function RegisterWorkspace({ centralDomain }: Props) {
    const [subdomain, setSubdomain] = useState('');

    return (
        <>
            <Head title="Create your workspace" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Workspace name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    placeholder="Acme Inc"
                                    className="h-11 rounded-xl"
                                    onChange={(e) => {
                                        if (!subdomain) {
                                            setSubdomain(slugify(e.target.value));
                                        }
                                    }}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="subdomain">Workspace URL</Label>
                                <div className="flex h-11 items-center rounded-xl border border-input transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50">
                                    <Input
                                        id="subdomain"
                                        name="subdomain"
                                        type="text"
                                        required
                                        tabIndex={2}
                                        autoComplete="off"
                                        autoCapitalize="none"
                                        spellCheck={false}
                                        placeholder="acme"
                                        value={subdomain}
                                        onChange={(e) =>
                                            setSubdomain(slugify(e.target.value))
                                        }
                                        className="h-full border-0 bg-transparent focus-visible:ring-0"
                                    />
                                    <span className="whitespace-nowrap pr-3 pl-1 text-sm text-muted-foreground">
                                        .{centralDomain}
                                    </span>
                                </div>
                                <InputError message={errors.subdomain} />
                            </div>

                            <hr className="border-border" />

                            <div className="grid gap-2">
                                <Label htmlFor="owner_name">Your name</Label>
                                <Input
                                    id="owner_name"
                                    name="owner_name"
                                    type="text"
                                    required
                                    tabIndex={3}
                                    autoComplete="name"
                                    placeholder="Jane Doe"
                                    className="h-11 rounded-xl"
                                />
                                <InputError message={errors.owner_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="owner_email">Email address</Label>
                                <Input
                                    id="owner_email"
                                    name="owner_email"
                                    type="email"
                                    required
                                    tabIndex={4}
                                    autoComplete="email"
                                    placeholder="jane@example.com"
                                    className="h-11 rounded-xl"
                                />
                                <InputError message={errors.owner_email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={5}
                                    autoComplete="new-password"
                                    placeholder="Password"
                                    className="h-11 rounded-xl"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    tabIndex={6}
                                    autoComplete="new-password"
                                    placeholder="Confirm password"
                                    className="h-11 rounded-xl"
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="mt-2 h-11 w-full rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-base font-semibold text-white shadow-lg shadow-emerald-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:from-emerald-500 hover:to-teal-600 hover:shadow-xl hover:shadow-emerald-600/35"
                                tabIndex={7}
                                data-test="register-workspace-button"
                            >
                                {processing && <Spinner />}
                                Create workspace
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Already have a workspace?{' '}
                            <TextLink href={login()} tabIndex={8}>
                                Log in
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

RegisterWorkspace.layout = {
    title: 'Create your workspace',
    description: 'Start your 14-day free trial. No credit card required.',
};
