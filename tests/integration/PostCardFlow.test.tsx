import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { PostCard } from '../../mobile/src/components/PostCard';
import { api } from '../../mobile/src/services/api';
import type { Post } from '../../mobile/src/types';

const samplePost: Post = {
  id: 101,
  body: 'Exploring #hapifyMe with @qa_bot!',
  added_by: {
    username: 'george_d',
    name: 'George Datcu',
    avatar: 'assets/images/profile_pics/defaults/head_deep_blue.png',
  },
  date_added: '2026-12-05 10:00:00',
  time_ago: '2h ago',
  likes_count: 5,
  comments_count: 2,
  shares_count: 1,
  views_count: 40,
  user_context: {
    has_liked: false,
    user_reaction: null,
    is_saved: false,
    is_author: false,
  },
  poll: {
    id: 7,
    question: 'Favorite test layer?',
    total_votes: 10,
    user_has_voted: false,
    user_voted_opt: null,
    options: [
      { id: 1, option_text: 'Vitest Unit', votes: 6, percent: 60, user_voted: false },
      { id: 2, option_text: 'Playwright E2E', votes: 4, percent: 40, user_voted: false },
    ],
  },
};

describe('Layer 2 — PostCard Component Integration Flow', () => {
  beforeEach(() => {
    vi.restoreAllMocks();
  });

  it('renders author metadata, post body, hashtag, and poll options', () => {
    const onTagPress = vi.fn();
    render(<PostCard post={samplePost} onTagPress={onTagPress} />);

    expect(screen.getByText('George Datcu')).toBeInTheDocument();
    expect(screen.getByText(/@george_d/)).toBeInTheDocument();
    expect(screen.getByText('Favorite test layer?')).toBeInTheDocument();
    expect(screen.getByText('Vitest Unit')).toBeInTheDocument();
    expect(screen.getByText('Playwright E2E')).toBeInTheDocument();
  });

  it('optimistically toggles like reaction and calls /posts/:id/react', async () => {
    const user = userEvent.setup();
    const postSpy = vi.spyOn(api, 'post').mockResolvedValueOnce({ data: { success: true } } as any);

    render(<PostCard post={samplePost} />);

    const likeButton = screen.getByTestId('icon-heart-outline').closest('button')!;
    await user.click(likeButton);

    await waitFor(() => {
      expect(postSpy).toHaveBeenCalledWith('/posts/101/react', { reaction: 'like' });
    });
    expect(screen.getByText('6')).toBeInTheDocument();
  });

  it('rolls back optimistic like count when API call fails', async () => {
    const user = userEvent.setup();
    vi.spyOn(api, 'post').mockRejectedValueOnce(new Error('Network error'));

    render(<PostCard post={samplePost} />);

    const likeButton = screen.getByTestId('icon-heart-outline').closest('button')!;
    await user.click(likeButton);

    await waitFor(() => {
      expect(screen.getByText('5')).toBeInTheDocument();
    });
  });

  it('submits a poll vote and updates poll state from server response', async () => {
    const user = userEvent.setup();
    const postSpy = vi.spyOn(api, 'post').mockResolvedValueOnce({
      data: {
        success: true,
        data: {
          ...samplePost.poll!,
          total_votes: 11,
          user_has_voted: true,
          user_voted_opt: 1,
          options: [
            { id: 1, option_text: 'Vitest Unit', votes: 7, percent: 64, user_voted: true },
            { id: 2, option_text: 'Playwright E2E', votes: 4, percent: 36, user_voted: false },
          ],
        },
      },
    } as any);

    render(<PostCard post={samplePost} />);

    await user.click(screen.getByText('Vitest Unit'));

    await waitFor(() => {
      expect(postSpy).toHaveBeenCalledWith('/posts/101/poll/vote', { option_id: 1 });
      expect(screen.getByText(/11 votes/i)).toBeInTheDocument();
    });
  });
});
