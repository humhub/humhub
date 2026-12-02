import { describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import { mount } from '@vue/test-utils';
import EntityCard from '../../vue/EntityCard.vue';
import EntityCardSkeleton from '../../vue/EntityCardSkeleton.vue';

await import('../../resources/js/humhub/humhub.vue.js');

const mountCard = (props = {}, slots = {}) => mount(EntityCard, { props: { title: 'Intro to Vue', ...props }, slots });

describe('EntityCard', () => {
    it('renders only the title and an empty body without anything else', () => {
        const wrapper = mountCard();

        expect(wrapper.classes()).toEqual(['card', 'entity-card']);
        // The banner cover is grey without an image, but there
        expect(wrapper.find('.entity-card-cover').attributes('style')).toBeUndefined();
        expect(wrapper.find('span.entity-card-title').text()).toBe('Intro to Vue');
        expect(wrapper.find('.entity-card-subtitle').exists()).toBe(false);
        expect(wrapper.find('.entity-card-body').text()).toBe('');
        expect(wrapper.find('.entity-card-pill').exists()).toBe(false);
        expect(wrapper.find('.entity-card-tags').exists()).toBe(false);
        expect(wrapper.find('.entity-card-footer').exists()).toBe(false);
    });

    it('links the title, opening an external one in a new tab', () => {
        const wrapper = mountCard({ url: '/c/1', subtitle: 'Beginner', text: 'Learn the basics.' });

        const title = wrapper.find('a.entity-card-title');
        expect(title.attributes('href')).toBe('/c/1');
        expect(title.attributes('target')).toBeUndefined();
        expect(wrapper.find('.entity-card-subtitle').text()).toBe('Beginner');
        expect(wrapper.find('.entity-card-body .entity-card-text').text()).toBe('Learn the basics.');

        const external = mountCard({ url: 'https://example.com', external: true });
        expect(external.find('a.entity-card-title').attributes('target')).toBe('_blank');
        expect(external.find('a.entity-card-title').attributes('rel')).toBe('noopener');
    });

    describe('cover', () => {
        it('shows a banner as background image', () => {
            const wrapper = mountCard({ coverUrl: '/banner.jpg' });
            expect(wrapper.find('.entity-card-cover').attributes('style')).toContain('background-image: url("/banner.jpg")');
        });

        it('shows a plain cover with a linked image', () => {
            const wrapper = mountCard({ cover: 'plain', coverUrl: '/ignored.jpg', imageUrl: '/icon.png', url: '/m/1' });

            const cover = wrapper.find('.entity-card-cover');
            expect(cover.classes()).toContain('entity-card-cover-plain');
            expect(cover.attributes('style')).toBeUndefined();
            const link = cover.find('a');
            expect(link.attributes('href')).toBe('/m/1');
            expect(link.attributes('aria-hidden')).toBe('true');
            expect(link.attributes('tabindex')).toBe('-1');
            expect(link.find('img.entity-card-image').attributes('src')).toBe('/icon.png');
        });

        it('shows a 16:9 media picture', () => {
            const wrapper = mountCard({ cover: 'media', coverUrl: '/course.jpg' });

            const cover = wrapper.find('.entity-card-cover');
            expect(cover.classes()).toContain('entity-card-cover-media');
            expect(cover.attributes('style')).toContain('background-image: url("/course.jpg")');
        });

        it('has no cover with `none`, unless there are badges', () => {
            expect(mountCard({ cover: 'none' }).find('.entity-card-cover').exists()).toBe(false);

            const badged = mountCard({ cover: 'none', badgesClass: 'course-card-badges' }, { badges: () => h('span', { class: 'badge' }, 'New') });
            expect(badged.find('.entity-card-cover').classes()).toContain('entity-card-cover-plain');
            expect(badged.find('.entity-card-badges').classes()).toContain('course-card-badges');
            expect(badged.find('.entity-card-badges .badge').text()).toBe('New');
        });

        it('follows a badges slot added and removed after the first render with `none`', async () => {
            const Host = {
                data: () => ({ show: false }),
                render() {
                    return h(EntityCard, { title: 'x', cover: 'none' }, this.show ? { badges: () => h('span', { class: 'badge' }, 'New') } : {});
                },
            };
            const wrapper = mount(Host);
            expect(wrapper.find('.entity-card-cover').exists()).toBe(false);

            await wrapper.setData({ show: true });
            expect(wrapper.find('.entity-card-cover .entity-card-badges .badge').text()).toBe('New');

            await wrapper.setData({ show: false });
            expect(wrapper.find('.entity-card-cover').exists()).toBe(false);
        });

        it('takes an avatar through the image slot', () => {
            const wrapper = mountCard({ imageUrl: '/ignored.png' }, { image: () => h('a', { class: 'entity-card-avatar' }) });

            expect(wrapper.find('.entity-card-avatar').exists()).toBe(true);
            expect(wrapper.find('.entity-card-image').exists()).toBe(false);
        });
    });

    it('shows the stats as buttons or as text', async () => {
        const wrapper = mountCard({
            stats: [
                { kind: 'followers', icon: 'ti-user-check', count: 3, label: '3 Followers', clickable: true },
                { kind: 'members', icon: 'ti-users-group', count: 7, label: '7 Members' },
            ],
        });

        const followers = wrapper.find('button.entity-card-stat-followers');
        expect(followers.attributes('aria-label')).toBe('3 Followers');
        expect(followers.attributes('data-bs-toggle')).toBe('tooltip');
        expect(followers.attributes('data-bs-title')).toBe('3 Followers');
        expect(followers.find('i').classes()).toEqual(['ti', 'ti-user-check']);
        await followers.trigger('click');
        expect(wrapper.emitted('stat-click')).toEqual([['followers']]);

        const members = wrapper.find('span.entity-card-stat-members');
        expect(members.attributes('data-bs-title')).toBe('7 Members');
        expect(members.attributes('title')).toBeUndefined();
        expect(members.find('.visually-hidden').text()).toBe('7 Members');
    });

    describe('tags', () => {
        const tags = [' Design ', '', 'Ops', 'A', 'B', 'C', 'D'];

        it('are filter buttons when the host listens, at most five', async () => {
            const onFilterTag = vi.fn();
            const wrapper = mountCard({ tags, onFilterTag });

            const buttons = wrapper.findAll('button.entity-card-tag');
            expect(buttons.map((tag) => tag.text())).toEqual(['Design', 'Ops', 'A', 'B', 'C']);
            expect(buttons[0].attributes('aria-label')).toBe('Filter by Design');
            expect(buttons[0].attributes('data-bs-toggle')).toBe('tooltip');
            expect(buttons[0].attributes('data-bs-title')).toBe('Filter by Design');
            await buttons[0].trigger('click');
            expect(onFilterTag).toHaveBeenCalledWith('Design');
        });

        it('link to the tag URL otherwise', () => {
            const wrapper = mountCard({ tags: ['R&D'], tagUrl: '/courses?tag={tag}' });
            const link = wrapper.find('a.entity-card-tag');
            expect(link.attributes('href')).toBe('/courses?tag=R%26D');
            expect(link.attributes('aria-label')).toBe('Filter by R&D');
            expect(link.attributes('data-bs-title')).toBe('Filter by R&D');
        });

        it('keep their label but show no tooltip with tagTooltip off', () => {
            const buttons = mountCard({ tags: ['Design'], onFilterTag: vi.fn(), tagTooltip: false });
            const button = buttons.find('button.entity-card-tag');
            expect(button.attributes('aria-label')).toBe('Filter by Design');
            expect(button.attributes('data-bs-toggle')).toBeUndefined();
            expect(button.attributes('title')).toBeUndefined();

            const link = mountCard({ tags: ['Design'], tagUrl: '/courses?tag={tag}', tagTooltip: false }).find('a.entity-card-tag');
            expect(link.attributes('aria-label')).toBe('Filter by Design');
            expect(link.attributes('data-bs-toggle')).toBeUndefined();
        });

        it('are plain chips without either, and respect maxTags', () => {
            const wrapper = mountCard({ tags, maxTags: 2 });
            expect(wrapper.findAll('span.entity-card-tag').map((tag) => tag.text())).toEqual(['Design', 'Ops']);
        });
    });

    it('renders the body, subtitle, title and actions slots', () => {
        const wrapper = mountCard({ text: 'replaced' }, {
            default: () => h('p', { class: 'course-progress' }, '40%'),
            subtitle: () => h('p', { class: 'entity-card-subtitle' }, 'by Sara'),
            title: () => h('mark', 'Intro'),
            actions: () => h('button', { class: 'btn entity-card-action' }, 'Enroll'),
        });

        expect(wrapper.find('.entity-card-body').text()).toBe('40%');
        expect(wrapper.find('.entity-card-subtitle').text()).toBe('by Sara');
        expect(wrapper.find('.entity-card-title mark').text()).toBe('Intro');
        expect(wrapper.find('.entity-card-footer .entity-card-action').text()).toBe('Enroll');
    });

    it('shows a disabled placeholder while the actions load', () => {
        const wrapper = mountCard({ actionsLoading: true }, { actions: () => h('button', 'Enroll') });

        const placeholder = wrapper.find('.entity-card-footer .entity-card-placeholder');
        expect(placeholder.attributes('disabled')).toBeDefined();
        expect(placeholder.attributes('aria-hidden')).toBe('true');
        expect(placeholder.classes()).toEqual(expect.arrayContaining(['btn', 'btn-light']));
        expect(wrapper.text()).not.toContain('Enroll');
    });

    it('takes the host class on its root', () => {
        const wrapper = mount(EntityCard, { props: { title: 'x' }, attrs: { class: 'course-card' } });
        expect(wrapper.classes()).toEqual(['card', 'entity-card', 'course-card']);
    });
});

describe('EntityCardSkeleton', () => {
    it('has the banner cover of the entity card by default', () => {
        const wrapper = mount(EntityCardSkeleton);

        expect(wrapper.find('.entity-card-cover').classes()).toEqual(['entity-card-cover']);
        expect(wrapper.find('.entity-card-skeleton-avatar').exists()).toBe(true);
        expect(wrapper.findAll('.entity-card-skeleton-line')).toHaveLength(2);
        expect(wrapper.find('.entity-card-tags').exists()).toBe(false);
        expect(wrapper.find('.entity-card-skeleton-icon').exists()).toBe(true);
    });

    it('has the plain cover of the module card', () => {
        const wrapper = mount(EntityCardSkeleton, { props: { cover: 'plain' } });

        expect(wrapper.find('.entity-card-cover-plain .entity-card-skeleton-image').exists()).toBe(true);
        expect(wrapper.findAll('.entity-card-skeleton-line')).toHaveLength(2);
        expect(wrapper.find('.entity-card-tags').exists()).toBe(false);
        expect(wrapper.find('.entity-card-skeleton-icon').exists()).toBe(true);
    });

    it('takes the geometry of another card', () => {
        const wrapper = mount(EntityCardSkeleton, { props: { subtitle: false, lines: 3, showTags: true, icon: false } });

        expect(wrapper.find('.entity-card-cover').classes()).toEqual(['entity-card-cover']);
        expect(wrapper.find('.entity-card-skeleton-avatar').exists()).toBe(true);
        expect(wrapper.find('.entity-card-skeleton-subtitle').exists()).toBe(false);
        const lines = wrapper.findAll('.entity-card-skeleton-line');
        expect(lines.map((line) => line.classes().includes('entity-card-skeleton-line-short'))).toEqual([false, false, true]);
        expect(wrapper.findAll('.entity-card-skeleton-tag')).toHaveLength(3);
        expect(wrapper.find('.entity-card-skeleton-icon').exists()).toBe(false);
    });

    it('has the covers media (a 16:9 placeholder) and none (no cover) of the entity card', () => {
        const media = mount(EntityCardSkeleton, { props: { cover: 'media' } });
        const cover = media.find('.entity-card-cover');
        expect(cover.classes()).toEqual(['entity-card-cover', 'entity-card-cover-media', 'placeholder']);
        expect(cover.element.children).toHaveLength(0);

        const none = mount(EntityCardSkeleton, { props: { cover: 'none' } });
        expect(none.find('.entity-card-cover').exists()).toBe(false);
        expect(none.find('.entity-card-skeleton-image').exists()).toBe(false);
        expect(none.element.firstElementChild.classList.contains('entity-card-header')).toBe(true);
    });
});
