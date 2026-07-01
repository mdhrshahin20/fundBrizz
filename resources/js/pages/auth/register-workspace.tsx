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
                                <div className="flex items-center rounded-md border border-input focus-within:ring-1 focus-within:ring-ring">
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
                                        className="border-0 focus-visible:ring-0"
                                    />
                                    <span className="whitespace-nowrap px-3 text-sm text-muted-foreground">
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
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 w-full"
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
