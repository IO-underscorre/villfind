import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { HttpError } from '@/api/http';
import ConversationThread from '@/components/conversations/ConversationThread.vue';

const conversation = {
  id: 3,
  villain: { id: 4, name: 'Joker', slug: 'joker', image_url: null },
  client: { name: 'Jane Client' },
  open: true,
  messages: [
    { id: 1, from_villain: false, body: 'Can you ruin my rival?', sent_at: '2026-12-10T10:00:00Z' },
    { id: 2, from_villain: true, body: 'Deal.', sent_at: '2026-12-10T11:00:00Z' },
  ],
};

/** The thread of the client's side, with a send function that does nothing. */
const mountThread = (props) =>
  mount(ConversationThread, { props: { conversation, side: 'client', send: vi.fn(), ...props } });

describe('ConversationThread', () => {
  it('tells apart what each side wrote', () => {
    const client = mountThread();
    const [first, second] = client.findAll('.message');
    expect(first.classes()).toContain('mine');
    expect(first.find('.sender').text()).toBe('You');
    expect(second.find('.sender').text()).toBe('Joker');

    const villain = mountThread({ side: 'villain' });
    expect(villain.findAll('.message')[0].find('.sender').text()).toBe('Jane Client');
    expect(villain.findAll('.message')[1].classes()).toContain('mine');
  });

  it('sends a reply and shows it at the bottom', async () => {
    const send = vi.fn().mockResolvedValue({
      data: {
        data: { id: 5, from_villain: false, body: 'When?', sent_at: '2026-12-10T12:00:00Z' },
      },
    });
    const wrapper = mountThread({ send });

    await wrapper.find('textarea').setValue('When?');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(send).toHaveBeenLastCalledWith('When?');
    expect(wrapper.findAll('.message')).toHaveLength(3);
    expect(wrapper.findAll('.message')[2].text()).toContain('When?');
    expect(wrapper.find('textarea').element.value).toBe('');
  });

  it('shows why a reply was refused', async () => {
    const send = vi.fn().mockRejectedValue(
      new HttpError('conflict', {
        status: 409,
        data: { message: 'This villain is no longer on Villfind.' },
      }),
    );
    const wrapper = mountThread({ send });

    await wrapper.find('textarea').setValue('Hello?');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.find('[role="alert"]').text()).toBe('This villain is no longer on Villfind.');
    expect(wrapper.findAll('.message')).toHaveLength(2);
  });

  it('has no reply box once the other side is gone', () => {
    const wrapper = mountThread({ conversation: { ...conversation, villain: null, open: false } });

    expect(wrapper.find('form').exists()).toBe(false);
    expect(wrapper.text()).toContain('no longer on Villfind');
    expect(wrapper.findAll('.message')[1].find('.sender').text()).toBe(
      'A villain no longer on Villfind',
    );
  });
});
