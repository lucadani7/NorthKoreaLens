import LanguageWelcome from '@/components/language-welcome';
import { useUrlLocale } from '@/hooks/use-url-locale';
import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    useUrlLocale();

    return (
        <AuthLayoutTemplate title={title} description={description}>
            {children}
            <LanguageWelcome />
        </AuthLayoutTemplate>
    );
}
