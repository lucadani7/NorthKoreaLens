import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    index as editorialReportsIndex,
    store as storeEditorialReport,
} from '@/routes/editorial-reports';
import SectionsLayout from '@/components/sections-layout';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Props = {
    post: { id: number; title: string } | null;
    pageUrl: string;
    status: string | null;
};

const fieldClass =
    'mt-1 min-h-11 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';

export default function CreateEditorialReport({
    post,
    pageUrl,
    status,
}: Props) {
    const { t, locale } = useTranslation();
    const form = useForm({
        post_id: post?.id ?? '',
        page_url: pageUrl,
        category: '',
        excerpt: '',
        description: '',
        reporter_email: '',
        website: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(storeEditorialReport.url({ locale }), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={t('Report an editorial issue')} />

            <SectionsLayout className="max-w-3xl gap-0">
                <header className="mb-6">
                    <h1 className="font-display text-3xl leading-tight font-bold sm:text-4xl">
                        {t('Report an editorial issue')}
                    </h1>
                    <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        {t(
                            'Tell us about a translation, label, missing context, or source that needs attention. Reports are reviewed by the NK Lens team.',
                        )}
                    </p>
                </header>

                {status && (
                    <p
                        role="status"
                        className="mb-5 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200"
                    >
                        {status}
                    </p>
                )}

                <form
                    onSubmit={submit}
                    className="flex min-w-0 flex-col gap-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                >
                    {post && (
                        <>
                            <input
                                type="hidden"
                                name="post_id"
                                value={post.id}
                            />
                            <div className="min-w-0 rounded-lg border border-nk-blue/20 bg-nk-blue/5 p-3 text-sm dark:border-sky-300/20 dark:bg-sky-300/5">
                                <span className="font-semibold">
                                    {t('Article')}
                                </span>
                                <p className="mt-1 break-words text-slate-700 dark:text-slate-200">
                                    {post.title}
                                </p>
                            </div>
                        </>
                    )}

                    <label className="block min-w-0 text-sm font-semibold">
                        {t('Category')}
                        <select
                            name="category"
                            required
                            value={form.data.category}
                            onChange={(event) =>
                                form.setData('category', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.category)}
                            className={fieldClass}
                        >
                            <option value="">{t('Choose a category')}</option>
                            <option value="translation">
                                {t('Translation sounds wrong')}
                            </option>
                            <option value="label">
                                {t('A label feels unfair')}
                            </option>
                            <option value="missing_context">
                                {t('Missing context')}
                            </option>
                            <option value="broken_source">
                                {t('Problem with a source or link')}
                            </option>
                            <option value="other">{t('Other')}</option>
                        </select>
                        {form.errors.category && (
                            <span className="mt-1 block text-sm text-red-700 dark:text-red-300">
                                {form.errors.category}
                            </span>
                        )}
                    </label>

                    <label className="block min-w-0 text-sm font-semibold">
                        {t('Page or article URL')}
                        <span className="font-normal text-slate-500 dark:text-slate-400">
                            {' '}
                            ({t('optional when an article is selected')})
                        </span>
                        <input
                            type="text"
                            name="page_url"
                            maxLength={2048}
                            value={form.data.page_url}
                            onChange={(event) =>
                                form.setData('page_url', event.target.value)
                            }
                            placeholder="https://…"
                            aria-invalid={Boolean(form.errors.page_url)}
                            className={fieldClass}
                        />
                        {form.errors.page_url && (
                            <span className="mt-1 block text-sm text-red-700 dark:text-red-300">
                                {form.errors.page_url}
                            </span>
                        )}
                    </label>

                    <label className="block min-w-0 text-sm font-semibold">
                        {t('Text or label in question')}
                        <span className="font-normal text-slate-500 dark:text-slate-400">
                            {' '}
                            ({t('optional')})
                        </span>
                        <textarea
                            name="excerpt"
                            rows={3}
                            maxLength={5000}
                            value={form.data.excerpt}
                            onChange={(event) =>
                                form.setData('excerpt', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.excerpt)}
                            className={cn(fieldClass, 'resize-y')}
                        />
                        {form.errors.excerpt && (
                            <span className="mt-1 block text-sm text-red-700 dark:text-red-300">
                                {form.errors.excerpt}
                            </span>
                        )}
                    </label>

                    <label className="block min-w-0 text-sm font-semibold">
                        {t('What should we review?')}
                        <textarea
                            name="description"
                            rows={5}
                            minLength={10}
                            maxLength={5000}
                            required
                            value={form.data.description}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.description)}
                            className={cn(fieldClass, 'resize-y')}
                        />
                        <span className="mt-1 block font-normal text-slate-500 dark:text-slate-400">
                            {t(
                                'Explain what seems wrong and, if useful, suggest a correction or add context.',
                            )}
                        </span>
                        {form.errors.description && (
                            <span className="mt-1 block text-sm text-red-700 dark:text-red-300">
                                {form.errors.description}
                            </span>
                        )}
                    </label>

                    <label className="block min-w-0 text-sm font-semibold">
                        {t('Email for a reply')}
                        <span className="font-normal text-slate-500 dark:text-slate-400">
                            {' '}
                            ({t('optional')})
                        </span>
                        <input
                            type="email"
                            name="reporter_email"
                            maxLength={255}
                            autoComplete="email"
                            value={form.data.reporter_email}
                            onChange={(event) =>
                                form.setData(
                                    'reporter_email',
                                    event.target.value,
                                )
                            }
                            aria-invalid={Boolean(form.errors.reporter_email)}
                            className={fieldClass}
                        />
                        <span className="mt-1 block font-normal text-slate-500 dark:text-slate-400">
                            {t(
                                'Your email is only visible to the editorial team and is never published.',
                            )}
                        </span>
                        {form.errors.reporter_email && (
                            <span className="mt-1 block text-sm text-red-700 dark:text-red-300">
                                {form.errors.reporter_email}
                            </span>
                        )}
                    </label>

                    <div
                        aria-hidden="true"
                        className="absolute -left-[10000px] h-px w-px overflow-hidden"
                    >
                        <label>
                            Website
                            <input
                                type="text"
                                name="website"
                                tabIndex={-1}
                                autoComplete="off"
                                value={form.data.website}
                                onChange={(event) =>
                                    form.setData('website', event.target.value)
                                }
                            />
                        </label>
                    </div>

                    {form.errors.website && (
                        <p
                            role="alert"
                            className="text-sm text-red-700 dark:text-red-300"
                        >
                            {form.errors.website}
                        </p>
                    )}

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="min-h-11 w-full rounded-lg bg-nk-blue px-5 py-2.5 text-sm font-semibold text-white hover:bg-nk-blue/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-fit dark:bg-sky-700 dark:hover:bg-sky-600"
                    >
                        {form.processing ? t('Sending…') : t('Send report')}
                    </button>
                </form>

                <p className="mt-5 text-sm">
                    <Link
                        href={editorialReportsIndex.url({ locale })}
                        className="font-semibold text-nk-blue underline underline-offset-4 hover:text-nk-blue/80 dark:text-sky-300 dark:hover:text-sky-200"
                    >
                        {t('Read the editorial report journal')}
                    </Link>
                </p>
            </SectionsLayout>
        </>
    );
}
