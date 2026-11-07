import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  FlatList,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Image,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { Post, Comment } from '../types';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { PostCard } from '../components/PostCard';

export const PostDetailScreen = ({ route }: any) => {
  const { postId } = route.params;
  const [post, setPost] = useState<Post | null>(null);
  const [comments, setComments] = useState<Comment[]>([]);
  const [newComment, setNewComment] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const fetchPostAndComments = async () => {
    try {
      const [postRes, commentsRes] = await Promise.all([
        api.get(`/posts/${postId}`),
        api.get(`/posts/${postId}/comments`),
      ]);

      if (postRes.data?.success) {
        setPost(postRes.data.data);
      }
      if (commentsRes.data?.success) {
        setComments(commentsRes.data.data);
      }
    } catch (e) {
      console.warn('Error loading post details:', e);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchPostAndComments();
  }, [postId]);

  const handleSendComment = async () => {
    if (!newComment.trim()) return;

    setIsSubmitting(true);
    try {
      const res = await api.post(`/posts/${postId}/comments`, {
        body: newComment.trim(),
      });

      if (res.data?.success) {
        const addedComment: Comment = res.data.data;
        setComments(prev => [addedComment, ...prev]);
        setNewComment('');
        if (post) {
          const currentCount = post.comments_count ?? post.comments ?? 0;
          setPost({ ...post, comments_count: currentCount + 1, comments: currentCount + 1 });
        }
      }
    } catch (e) {
      console.warn('Failed to add comment:', e);
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading || !post) {
    return (
      <View style={styles.center}>
        <ActivityIndicator size="large" color={colors.primary} />
      </View>
    );
  }

  return (
    <KeyboardAvoidingView
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      keyboardVerticalOffset={Platform.OS === 'ios' ? 90 : 0}
      style={styles.container}
    >
      <FlatList
        data={comments}
        keyExtractor={(item) => item.id.toString()}
        ListHeaderComponent={
          <View>
            <PostCard post={post} />
            <Text style={styles.commentsHeading}>
              Comments ({comments.length})
            </Text>
          </View>
        }
        renderItem={({ item }) => (
          <View style={styles.commentCard}>
            <Image
              source={{ uri: getFullImageUrl(item.author.avatar) }}
              style={styles.commentAvatar}
            />
            <View style={styles.commentBody}>
              <View style={styles.commentTop}>
                <Text style={styles.commentName}>{item.author.name}</Text>
                <Text style={styles.commentTime}>{item.time_ago}</Text>
              </View>
              <Text style={styles.commentText}>{item.body}</Text>
            </View>
          </View>
        )}
        ListEmptyComponent={
          <Text style={styles.emptyText}>No comments yet. Start the conversation!</Text>
        }
        contentContainerStyle={styles.scrollContent}
      />

      {/* Comment Input Bar */}
      <View style={styles.inputBar}>
        <TextInput
          style={styles.commentInput}
          placeholder="Write a comment..."
          placeholderTextColor={colors.textLight}
          value={newComment}
          onChangeText={setNewComment}
          multiline
        />
        <TouchableOpacity
          style={[styles.sendBtn, !newComment.trim() && styles.btnDisabled]}
          onPress={handleSendComment}
          disabled={!newComment.trim() || isSubmitting}
        >
          {isSubmitting ? (
            <ActivityIndicator size="small" color="#0f172a" />
          ) : (
            <Ionicons name="arrow-up" size={20} color="#0f172a" />
          )}
        </TouchableOpacity>
      </View>
    </KeyboardAvoidingView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: colors.background,
  },
  scrollContent: {
    paddingVertical: 14,
  },
  commentsHeading: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '800',
    marginHorizontal: 16,
    marginTop: 8,
    marginBottom: 12,
  },
  commentCard: {
    flexDirection: 'row',
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  commentAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    marginRight: 10,
  },
  commentBody: {
    flex: 1,
    backgroundColor: colors.cardBackground,
    borderRadius: 12,
    padding: 10,
  },
  commentTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 4,
  },
  commentName: {
    color: colors.text,
    fontWeight: '700',
    fontSize: 14,
  },
  commentTime: {
    color: colors.textLight,
    fontSize: 12,
  },
  commentText: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 20,
  },
  emptyText: {
    color: colors.textMuted,
    textAlign: 'center',
    padding: 24,
  },
  inputBar: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 12,
    backgroundColor: colors.cardBackground,
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
  },
  commentInput: {
    flex: 1,
    backgroundColor: colors.inputBg,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: colors.inputBorder,
    paddingHorizontal: 16,
    paddingVertical: 8,
    color: colors.text,
    fontSize: 14,
    maxHeight: 100,
    marginRight: 10,
  },
  sendBtn: {
    backgroundColor: colors.primary,
    width: 40,
    height: 40,
    borderRadius: 20,
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnDisabled: {
    opacity: 0.5,
  },
});
