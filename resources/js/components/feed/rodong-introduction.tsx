import { useTranslation } from '@/hooks/use-translation';

function NewspaperText({ text }: { text: string }) {
    const [before, after] = text.split(':newspaper');

    return (
        <>
            {before}
            <em>Rodong Sinmun</em>
            {after}
        </>
    );
}

export default function RodongIntroduction({
    showSouthKoreaNote,
}: {
    showSouthKoreaNote: boolean;
}) {
    const { t } = useTranslation();

    return (
        <div className="max-w-2xl space-y-3 rounded-xl bg-white px-5 py-4 text-[15px] leading-relaxed dark:bg-slate-900">
            <p>
                <NewspaperText
                    text={t(
                        'In this section we analyze articles from :newspaper, the official newspaper of the Workers’ Party of Korea in North Korea. We look at how the newspaper presents events and which propaganda techniques it uses. We include links to the original articles so readers can verify quotations, read them in context, and see what our analysis is based on.',
                    )}
                />
            </p>
            {showSouthKoreaNote && (
                <p role="note" className="border-t border-border pt-3">
                    <NewspaperText
                        text={t(
                            'For readers in South Korea, we show article references without direct links to the newspaper. Since December 30, 2025, the print edition of :newspaper has been available without special approval at designated libraries and centers.',
                        )}
                    />{' '}
                    <a
                        className="font-semibold text-nk-blue underline underline-offset-4 dark:text-sky-300"
                        href="https://en.yna.co.kr/view/AEN20251230006700315?utm_source=chatgpt.com"
                    >
                        {t('Yonhap, December 30, 2025')}
                    </a>
                </p>
            )}
        </div>
    );
}
