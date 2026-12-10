import KoreaMap, { type PlaceNews } from '@/components/geography/korea-map';
import MarkdownArticle from '@/components/markdown-article';
import { GEOGRAPHY } from '@/lib/section-groups';

export default function Geography({
    page,
    activePlace,
    centerOnPlace,
    placeNews,
}: {
    page: App.Data.PageData;
    activePlace: string;
    centerOnPlace: boolean;
    placeNews: PlaceNews[];
}) {
    return (
        <MarkdownArticle page={page} active={GEOGRAPHY}>
            <KoreaMap
                activePlace={activePlace}
                centerOnPlace={centerOnPlace}
                news={placeNews}
            />
        </MarkdownArticle>
    );
}
