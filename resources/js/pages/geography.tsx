import KoreaMap from '@/components/geography/korea-map';
import MarkdownArticle from '@/components/markdown-article';
import { GEOGRAPHY } from '@/lib/section-groups';

export default function Geography({ page }: { page: App.Data.PageData }) {
    return (
        <MarkdownArticle page={page} active={GEOGRAPHY}>
            <KoreaMap />
        </MarkdownArticle>
    );
}
