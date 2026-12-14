import { describe, expect, it } from 'vitest';
import { mount, RouterLinkStub } from '@vue/test-utils';
import VillainCard from '@/components/VillainCard.vue';

/** A card of the Joker, with the given fields changed. */
const mountCard = (villain) =>
  mount(VillainCard, {
    props: { villain: { slug: 'joker', name: 'Joker', services: [], ...villain } },
    global: { stubs: { RouterLink: RouterLinkStub } },
  });

// The five stars as full, half or empty
const stars = (wrapper) =>
  wrapper.findAll('.villain-reviews .star i').map((star) => {
    if (star.classes('fa-star-half-stroke')) return 'half';
    return star.classes('fa-solid') ? 'full' : 'empty';
  });

describe('VillainCard', () => {
  it('links to the villain page and to its contact form', () => {
    const links = mountCard().findAllComponents(RouterLinkStub);

    expect(links[0].props('to')).toEqual({ name: 'VillainDetail', params: { slug: 'joker' } });
    expect(links[1].props('to')).toMatchObject({ hash: '#contact-villain' });
  });

  it('shows the average of the reviews in stars, with a half star', () => {
    const wrapper = mountCard({ ratings: [{ value: 4 }, { value: 3 }] });

    expect(stars(wrapper)).toEqual(['full', 'full', 'full', 'half', 'empty']);
    expect(wrapper.text()).toContain('Reviews: 2');
  });

  it('shows empty stars without reviews', () => {
    expect(stars(mountCard({ ratings: [] }))).toEqual(Array(5).fill('empty'));
  });
});
