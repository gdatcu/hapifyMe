export interface User {
  id: number;
  username: string;
  first_name: string;
  last_name: string;
  name: string;
  email?: string;
  profile_pic?: string;
  avatar?: string;
  num_posts?: number;
  num_likes?: number;
  friends_count?: number;
  is_closed?: boolean;
  relationship?: {
    is_self: boolean;
    is_friend: boolean;
    request_sent: boolean;
    request_received: boolean;
    mutual_friends: number;
  };
  counts?: {
    unread_messages: number;
    unread_notifications: number;
    pending_requests: number;
  };
}

export interface PollOption {
  id: number;
  option_text: string;
  votes: number;
  percent: number;
  user_voted: boolean;
}

export interface Poll {
  id: number;
  question: string;
  total_votes: number;
  user_has_voted: boolean;
  user_voted_opt: number | null;
  options: PollOption[];
}

export interface Post {
  id: number;
  body: string;
  body_formatted?: string;
  added_by: {
    username: string;
    name: string;
    avatar: string;
  };
  user_to?: string | null;
  date_added: string;
  time_ago: string;
  is_edited?: boolean;
  image?: string | null;
  image_url?: string | null;
  likes?: number;
  likes_count?: number;
  comments?: number;
  comments_count?: number;
  shares?: number;
  shares_count?: number;
  views?: number;
  views_count?: number;
  is_liked?: boolean;
  user_reaction?: 'like' | 'love' | 'haha' | 'wow' | 'sad' | 'angry' | null;
  user_context?: {
    has_liked?: boolean;
    user_reaction?: 'like' | 'love' | 'haha' | 'wow' | 'sad' | 'angry' | null;
    is_saved?: boolean;
    is_author?: boolean;
  };
  is_saved?: boolean;
  is_pinned?: boolean;
  poll?: Poll | null;
  shared_post?: {
    id: number;
    added_by: {
      username: string;
      name: string;
      avatar: string;
    };
    body: string;
    date_added: string;
    image?: string | null;
    image_url?: string | null;
  } | null;
}

export interface Comment {
  id: number;
  post_id: number;
  body: string;
  body_formatted?: string;
  author: {
    username: string;
    name: string;
    avatar: string;
  };
  date_added: string;
  time_ago: string;
  can_delete: boolean;
}

export interface Conversation {
  partner: {
    username: string;
    name: string;
    avatar: string;
  };
  latest_message: {
    id: number;
    body: string;
    date: string;
    is_mine: boolean;
    opened: boolean;
  };
  unread_count: number;
  is_typing: boolean;
}

export interface Message {
  id: number;
  user_from: string;
  user_to: string;
  body: string;
  date: string;
  opened: boolean;
  is_mine: boolean;
}

export interface NotificationItem {
  id: number;
  user_from: {
    username: string;
    name: string;
    avatar: string;
  };
  message: string;
  link: string;
  date_added: string;
  opened: boolean;
  viewed: boolean;
}
